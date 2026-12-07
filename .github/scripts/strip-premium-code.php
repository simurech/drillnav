<?php
/**
 * Simulates the Freemius free-version preprocessor on a build folder:
 *
 * - removes `if ( drillnav_fs()->is__premium_only() ) { … }` and
 *   `if ( drillnav_fs()->can_use_premium_code__premium_only() ) { … }`
 *   blocks when that call is the sole condition (an else branch is kept),
 * - removes functions and methods whose name ends in `__premium_only`
 *   (including their doc comment).
 *
 * Works on PHP tokens, so braces inside strings and comments are ignored.
 *
 * Usage: php strip-premium-code.php <build-dir>
 */

if ( $argc < 2 || ! is_dir( $argv[1] ) ) {
	fwrite( STDERR, "Usage: php strip-premium-code.php <build-dir>\n" );
	exit( 2 );
}

const PREMIUM_CONDITIONS = array(
	'drillnav_fs()->is__premium_only()',
	'drillnav_fs()->can_use_premium_code__premium_only()',
);

function tok_text( $token ): string {
	return is_array( $token ) ? $token[1] : $token;
}

function tok_is( $token, int $type ): bool {
	return is_array( $token ) && $token[0] === $type;
}

/** Index of the next non-whitespace/non-comment token after $i, or -1. */
function next_code( array $tokens, int $i ): int {
	$n = count( $tokens );
	for ( $j = $i + 1; $j < $n; $j++ ) {
		if ( tok_is( $tokens[ $j ], T_WHITESPACE ) || tok_is( $tokens[ $j ], T_COMMENT ) || tok_is( $tokens[ $j ], T_DOC_COMMENT ) ) {
			continue;
		}
		return $j;
	}
	return -1;
}

/** Index of the token closing the bracket opened at $open ('(' or '{'). */
function match_close( array $tokens, int $open ): int {
	$depth = 0;
	$n     = count( $tokens );
	for ( $j = $open; $j < $n; $j++ ) {
		$t = tok_text( $tokens[ $j ] );
		if ( '(' === $t || '{' === $t || tok_is( $tokens[ $j ], T_CURLY_OPEN ) || tok_is( $tokens[ $j ], T_DOLLAR_OPEN_CURLY_BRACES ) ) {
			$depth++;
		} elseif ( ')' === $t || '}' === $t ) {
			$depth--;
			if ( 0 === $depth ) {
				return $j;
			}
		}
	}
	throw new RuntimeException( 'Unbalanced brackets' );
}

/**
 * Returns [start, end, replacement] token ranges to replace.
 *
 * @return array<int,array{0:int,1:int,2:string}>
 */
function find_ranges( array $tokens ): array {
	$ranges = array();
	$n      = count( $tokens );

	for ( $i = 0; $i < $n; $i++ ) {
		// 1. if ( <premium condition> ) { … } [else { … }]
		if ( tok_is( $tokens[ $i ], T_IF ) ) {
			$p = next_code( $tokens, $i );
			if ( $p < 0 || '(' !== tok_text( $tokens[ $p ] ) ) {
				continue;
			}
			$pc   = match_close( $tokens, $p );
			$cond = '';
			for ( $k = $p + 1; $k < $pc; $k++ ) {
				$cond .= tok_text( $tokens[ $k ] );
			}
			$cond = preg_replace( '/\s+/', '', $cond );
			if ( ! in_array( $cond, PREMIUM_CONDITIONS, true ) ) {
				continue;
			}
			$b = next_code( $tokens, $pc );
			if ( $b < 0 || '{' !== tok_text( $tokens[ $b ] ) ) {
				throw new RuntimeException( 'Premium if without braces at line ' . $tokens[ $i ][2] );
			}
			$bc          = match_close( $tokens, $b );
			$end         = $bc;
			$replacement = '';
			$e           = next_code( $tokens, $bc );
			if ( $e >= 0 && tok_is( $tokens[ $e ], T_ELSE ) ) {
				$eb = next_code( $tokens, $e );
				if ( '{' !== tok_text( $tokens[ $eb ] ) ) {
					throw new RuntimeException( 'Else without braces at line ' . $tokens[ $e ][2] );
				}
				$ebc = match_close( $tokens, $eb );
				for ( $k = $eb + 1; $k < $ebc; $k++ ) {
					$replacement .= tok_text( $tokens[ $k ] );
				}
				$end = $ebc;
			} elseif ( $e >= 0 && tok_is( $tokens[ $e ], T_ELSEIF ) ) {
				throw new RuntimeException( 'elseif after premium block is not supported (line ' . $tokens[ $e ][2] . ')' );
			}
			$ranges[] = array( $i, $end, $replacement );
			$i        = $end;
			continue;
		}

		// 2. function name__premium_only( … ) { … }
		if ( tok_is( $tokens[ $i ], T_FUNCTION ) ) {
			$name = next_code( $tokens, $i );
			if ( $name < 0 || ! tok_is( $tokens[ $name ], T_STRING ) || ! str_ends_with( $tokens[ $name ][1], '__premium_only' ) ) {
				continue;
			}
			// Walk back over modifiers and the doc comment.
			$start = $i;
			for ( $k = $i - 1; $k >= 0; $k-- ) {
				$t = $tokens[ $k ];
				if ( tok_is( $t, T_WHITESPACE ) ) {
					continue;
				}
				if ( tok_is( $t, T_PUBLIC ) || tok_is( $t, T_PRIVATE ) || tok_is( $t, T_PROTECTED ) || tok_is( $t, T_STATIC ) || tok_is( $t, T_FINAL ) || tok_is( $t, T_ABSTRACT ) || tok_is( $t, T_DOC_COMMENT ) ) {
					$start = $k;
					continue;
				}
				break;
			}
			// Find the body (skip the parameter list and return type).
			$k = next_code( $tokens, $name );
			$k = match_close( $tokens, $k );
			while ( $k < $n && '{' !== tok_text( $tokens[ $k ] ) ) {
				$k++;
			}
			$bc       = match_close( $tokens, $k );
			$ranges[] = array( $start, $bc, '' );
			$i        = $bc;
		}
	}
	return $ranges;
}

$changed = 0;
$it      = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $argv[1], FilesystemIterator::SKIP_DOTS ) );
foreach ( $it as $file ) {
	$path = $file->getPathname();
	if ( ! str_ends_with( $path, '.php' ) || str_contains( $path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR ) ) {
		continue;
	}
	$tokens = token_get_all( file_get_contents( $path ) );
	$ranges = find_ranges( $tokens );
	if ( ! $ranges ) {
		continue;
	}
	$skip = array();
	foreach ( $ranges as $r ) {
		$skip[ $r[0] ] = $r;
	}
	$out = '';
	$n   = count( $tokens );
	for ( $i = 0; $i < $n; $i++ ) {
		if ( isset( $skip[ $i ] ) ) {
			$out .= $skip[ $i ][2];
			$i    = $skip[ $i ][1];
			continue;
		}
		$out .= tok_text( $tokens[ $i ] );
	}
	file_put_contents( $path, $out );
	$changed++;
	echo 'stripped: ' . $path . ' (' . count( $ranges ) . ")\n";
}
echo "files changed: {$changed}\n";
