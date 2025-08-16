<?php
/*
    app-ep.php 
*/
//make sure user is signed in 
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";

//no reports please
error_reporting(0);

//default output
$json = "{ \"errors\": \"none\"}";

//flush results to client
header( 'Content-Type: application/json' );

//connect to db or bail
$db = "apps";
if( !$connection = mysqli_connect( $s, $u, $p, $db ) ):
   $errors = "could not connect to the db";
   $json = "{ \"errors\": \"Could not fetch apps\"}";
	echo $json;
	exit;
endif;

if( !isset($_REQUEST['command']) ):
   $json = "{ \"errors\": \"no command\"}";
	echo $json;
	exit;
endif;

switch( $_REQUEST['command'] ):

      case "fetch-app-list":
          $sql = "SELECT id,title,isDisplayed FROM `appNames`";
          $query = mysqli_query( $connection, $sql );            
          if( $query ):
              $res=[];
              while( $row = mysqli_fetch_assoc( $query ) ):
                  $res[] = $row;
              endwhile;
              $data = json_encode( $res );
              mysqli_free_result( $query );
              $json = "{ \"errors\": \"none\", \"data\": $data }";
          else:
		$dbError = mysqli_error($connection);
		$json = "{ \"errors\": \"Could not fetch apps\",\"dbError\": \"$dbError\"}";
          endif;
          break;

      case "fetch-displayed-apps":
          $sql = "SELECT title, linkPage, icon, colour FROM `appNames` WHERE isDisplayed=1 ORDER BY `hits` DESC";
          $query = mysqli_query( $connection, $sql );            
          if( $query ):
              $res=[];
              while( $row = mysqli_fetch_assoc( $query ) ):
                  $res[] = $row;
              endwhile;
              $data = json_encode( $res );
              mysqli_free_result( $query );
              $json = "{ \"errors\": \"none\", \"data\": $data }";
          else:
		$dbError = mysqli_error($connection);
		$json = "{ \"errors\": \"Could not fetch apps\",\"dbError\": \"$dbError\"}";
          endif;
          break;

      case "update-app":
           $sql = "UPDATE `appNames` 
           SET isDisplayed={$_REQUEST['isDisplayed']} 
           WHERE `id`={$_REQUEST['id']} ";
           $query = mysqli_query( $connection, $sql );
           if( !$query ):
               $json = "{ \"errors\": \"Could not update apps\"}";                
           endif; 
	        break;
            
      case "increment-app-rank":
       
			$sql = "UPDATE `appNames` SET `hits` = `hits`+1 WHERE `title` = '{$_REQUEST['app']}' ";
		  	$query = mysqli_query( $connection, $sql );
		    if( !$query ):
		    	 $json = "{ \"errors\": \"did not update app rank, $sql\"}";
		    endif;
			break;     
				      
      default:
          $json = "{ \"errors\": \"please stop dave, I'm frightened\"}";

endswitch;

if($connection)   mysqli_close( $connection );

echo $json;
