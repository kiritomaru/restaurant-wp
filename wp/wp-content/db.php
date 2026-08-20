<?php
// Force a TLS connection to the database (required by TiDB Cloud)
class WPDB_TLS extends wpdb {
    public function db_connect( $allow_bail = true ) {
        $this->is_mysql = true;
        mysqli_report( MYSQLI_REPORT_OFF );
        $this->dbh = mysqli_init();

        $host   = $this->dbhost;
        $port   = 3306;
        if ( strpos( $host, ':' ) !== false ) {
            list( $host, $port ) = explode( ':', $host, 2 );
            $port = (int) $port;
        }

        // This is the step wp-config flags cannot do:
        mysqli_ssl_set( $this->dbh, null, null, null, null, null );

        @mysqli_real_connect(
            $this->dbh, $host, $this->dbuser, $this->dbpassword,
            null, $port, null, MYSQLI_CLIENT_SSL
        );

        if ( mysqli_connect_errno() ) {
            $this->dbh = null;
            if ( $allow_bail ) {
                wp_die( 'DB connection failed: ' . mysqli_connect_error() );
            }
            return false;
        }

        $this->has_connected = true;
        $this->set_charset( $this->dbh );
        $this->ready = true;
        $this->set_sql_mode();
        $this->select( $this->dbname, $this->dbh );
        return true;
    }
}
$GLOBALS['wpdb'] = new WPDB_TLS( DB_USER, DB_PASSWORD, DB_NAME, DB_HOST );
