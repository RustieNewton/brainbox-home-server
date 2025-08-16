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
		<i class="fa fa-download" ></i> Export calendars
	</div>

	<div class="subTitleHeader" > 
		<a href="landing.php" >Go back</a>
	</div>

	<div id="main" class="inputForm">
		<!-- nb using form elem means we can get all the form elem into data in 1 go -->
		<form>
			<h3>Which calendars do you want?</h3>
			need a list of calendar here
			<select multiple name="calendar" class="bb-select" >
				<option value="0" >Choose</option>         
			</select>	

			<h3>Which format do you want?</h3>
			<select name="fileType" class="bb-select" >
				<option value="csv" >csv</option>
				<option value="sql" >sql</option>
				<option value="txt" >text file</option>          
			</select>
		</form>
	    <button class="bb-btn colour4 textcolour5 block" >Get file</button>

	</div>
	
	<div id="snackbar" ></div>

</div>
<script src="common.js" ></script>
<script src="calendar.js" ></script>

<?php 
	include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>

