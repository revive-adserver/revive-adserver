<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//FR" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-frameset.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
  <style type="text/css">
    body
    {
        background-position: top left;
        margin: 10px 10px 10px 10px;
    }

    /* Fonts */

    body, table, td, select
    {
    	font-family: Verdana, Arial, Helvetica, sans-serif;
    	font-size: 11px;
    }
  </style>
  <head>
    <meta http-equiv='Content-Type' content='text/html; charset=iso-8859-1'/>
  </head>
  <body>
    <h2>
    <?php
        require_once 'init.php';
    preg_match('/^(\d+\.\d+)/', VERSION, $aMatches);
    echo PRODUCT_NAME . ' ' . $aMatches[1];
    ?>
    Testing Suite
    </h2>
    <p>
      In order to run tests, please copy the test.conf.php file in the
      <?php echo PRODUCT_NAME; ?> /etc directory into the
      <?php echo PRODUCT_NAME; ?> /var directory, and edit the file,
      so that it contains your database server details, and your webpath
      access details.
    </p>
    <p>
      Please also ensure that the web server user has permission to write
      to the <?php echo PRODUCT_NAME; ?> /var and
      <?php echo PRODUCT_NAME; ?> /var/plugins directories.
    </p>
  </body>
</html>