<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

/*
FIXME SEE recoverData for select list populated by all databases tables...

if( $_SERVER['REQUEST_METHOD'] == 'POST'):

     //get db and tb names
     $db = $_REQUEST['db'];
     $tb = $_REQUEST['tb'];
     $serveruserID = $_SESSION['serveruserID'];

	switch( $_POST['fileType']):
		case "csv":
	     
		     //get data into rows
	     $rows = "";
	     //ONLY DATA belonging to the user
	     if( strtolower( $serveruser ) == 'administrator' ):
		$userCondition = "";
	     else:
		$userCondition = "WHERE `serveruserID`=$serveruserID";
	     endif;
	     $rows = getArrayFromDb("SELECT * FROM `$db`.`$tb` $userCondition ");

	    //generate a useful filename for the csv file
               $date = date("d-m-y");
               $filename = "$db-$tb-$date";
               $filename = str_replace(" ", "_", $filename); //replace white space
               if( $rows ){

                    header('Content-Type: text/csv; charset=utf-8');
                    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

                    $output = fopen("php://output", "w");
		    $header = true;
		    foreach( $rows as $row ):
			if( $header ):
			    fputcsv( $output, array_keys( $row ) );
			    $header = false;
			endif;
			fputcsv( $output, $row );
		    endforeach;
                    fclose($output);
                    //flush or exit ?
               } 
               break;

          case "sql":
               echo "you want sql";

               break;

          case "ical-all":
               echo "you want an ical file of all calendars";
               break;

          case "ical-calendar":
               echo "you want an ical file of a whole calendar";
               break;

          case "ical-event":
               echo "you want a single ical calendar record";
               break;

          case "vcard-one":
               echo "you want one vcard record";
               break;

          default:
               echo "not sure what to do here";

     endswitch;

     exit;

endif;
*/


?>

<div class="main-content" >
	<div class="titleHeader">
		<i class="fa fa-download" ></i> Export lists
	</div>

	<div class="subTitleHeader" > 
		<a href="index.php" >Go back</a>
	</div>
	<div id="main" class="inputForm">

		<h3>Select the database table you want</h3>
		  <select name="tb" class="bb-select" >
		       <option value="csv" >table 1</option>
		       <option value="sql" >table 2</option>
		       <option value="ical" >table 3</option>
		       <option value="vcard" >table 4</option>
		  </select>
		
		<h3>Select the format you want your data in</h3>
		  <select name="fileType" class="bb-select" >
		       <option value="csv" >csv</option>
		       <option value="sql" >sql</option>
		       <option value="txt" >text file</option>          
		  </select>
	     <button class="bb-btn colour4 textcolour5 block" >Get file</button>
	</div>
	
	<div id="snackbar" ></div>

</div>
<script src="common.js" ></script>
<script src="export.js" ></script>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

