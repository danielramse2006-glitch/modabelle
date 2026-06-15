<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'moda1_wp_6linv' );

/** Database username */
define( 'DB_USER', 'moda1_wp_fcjkp' );

/** Database password */
define( 'DB_PASSWORD', 'dRS$6iu6?He4_t@U' );

/** Database hostname */
define( 'DB_HOST', 'localhost:3306' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define('AUTH_KEY', '00@yc1ZN0Z%!rl59[p~Dq~:04r-N1RP8g;IP1gf|@~lb*ZE(Pww4_qnl3!FcHi@~');
define('SECURE_AUTH_KEY', 'h1+i|ZKbpZ67+(F77Odu|7S2GZE34Zd;I[p81-3d_k-MTSg-F@##zrRht-J_A1H3');
define('LOGGED_IN_KEY', 'd7c-o2a873%-VX3#ADq5/Q;s_3qN0/hs3@w_KROa1%|0a9Ph%H@c)e)C6J5Z(5+9');
define('NONCE_KEY', 'E/L;X)84AW_[*~E]l@&)2O_@#USoNE:9VqmpLsa5GWU]Ful29y&/8MYb~a59j|NC');
define('AUTH_SALT', '/o@9#-[l1P5h&Oyr]n9DF307qZ11+s6sh(-qw0M)HK;*9UK3W0Pg36V3~DZUrlMP');
define('SECURE_AUTH_SALT', '~7_9/re;|9dee5ylj520k+nNyLKM-Zk07#-L5:&dS/S;5)l~8f1SaT2BWzpM_GEr');
define('LOGGED_IN_SALT', 'S+e+zN5H07kjD]m:6A/45Be#f8i7;pgi7;TYw7#||384xY1;8_5vtwYOy-L|!0!F');
define('NONCE_SALT', 'H0g6qN~+5DK1L7bW_lA3El_G(wj680h5207Y3]tlgmQ+p;#d85+52;0-+m@I|0oj');


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'nbM0mVqMg_';


/* Add any custom values between this line and the "stop editing" line. */

define('WP_ALLOW_MULTISITE', true);
/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'DISALLOW_FILE_EDIT', true );
define( 'CONCATENATE_SCRIPTS', false );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
