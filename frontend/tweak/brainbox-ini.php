<?php
// the path to brainbox.ini is def in header.php as $PATH
// the ini file is parsed as $ini
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

$output = "";
if( strtolower( $_SESSION['serverUser'] ) !=  "administrator" ):
    $output = "<h2>You must sign in as administator to access this</h2>";
else:
    foreach( $ini as $key => $line ):
        //don't print admin password, it can't be accessed unless the user has used it
        if( $key == "ADMIN_PASSWORD" ) continue;
        $output .="<p><strong>$key</strong> : $line</p>";
    endforeach;
endif;

?>

<section class="main-content" >

    <div class="titleHeader">
        <i class="fa fa-cogs"></i> Brainbox ini file contents
    </div>

    <div class="subTitleHeader">
        <span onclick="window.history.back()">Go back</span> 
    </div>


    <div class=inputForm >
        <?php echo $output ?>
    </div>

</section>

<?php
include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>