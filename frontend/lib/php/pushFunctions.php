<?php

/*
	/lib/php/pushFunctions.php
	push libary readme at github
	https://github.com/Spomky/web-push-php
*/
require '/usr/local/bin/vendor/autoload.php';
	use Minishlink\WebPush\WebPush;
	use Minishlink\WebPush\Subscription;

function sendNotification( $payload, $browser ) {
	#
	#	use library
	#

	//get push ep and keys for all users
	global $connection, $tb; //$db and $tb are defined in ep
	$vapidPubKey = file_get_contents("vapidPublicKey");
	$vapidPriKey = file_get_contents("vapidPrivateKey");
	$vapidSubject = "Your Brainbox is calling";	// can be a mailto: or your website address

	$sql = "SELECT * FROM `$tb`";
	$stmt = mysqli_prepare( $connection, $sql );
	$execute = mysqli_stmt_execute( $stmt );
	$result = mysqli_stmt_get_result( $stmt );
	if( !$result ):
		$dbError = mysqli_error($connection);
		return $dbError;
	else:
		//get results into an array
		$subscriptions = [];
		while( $row = mysqli_fetch_assoc( $result ) ):
			$subscriptions[] = $row;
		endwhile;
	endif;
	//TODO we may have to work out which browser we are using, to structure the sub properly, hence $browser arg
	//get an arr of notif
	$notifications = [];
	foreach( $subscriptions as $subscription ):
		$a = [
         'endpoint' => $subscription['endpoint'], // Firefox 43+,
         'publicKey' => $subscription['p256dh'], // WHAT IS THIS ? base 64 encoded, should be 88 chars
         'authToken' => $subscription['auth'] // base 64 encoded, should be 24 chars
      ];
		$notification["subscription"] = Subscription::create($a);
		$notification["payload"] = $payload; //passed as arg 1
		//add to arr
		$notifications[] = $notification;
	endforeach;	
	
	//vapid auth
	$auth = [
		 'VAPID' => [
		     'subject' => "$vapidSubject", 
		     'publicKey' => "$vapidPubKey",
		     'privateKey' => "$vapidPriKey"
		 ]
	];

	$webPush = new WebPush($auth);
	// send multiple notifications with payload
	foreach ($notifications as $notification):
		 $webPush->queueNotification(
		     $notification['subscription'],
		     $notification['payload'] // optional (defaults null)
		 );
	endforeach;

	foreach ($webPush->flush() as $report):
		$results = [];
		$endpoint = $report->getRequest()->getUri()->__toString();

		if ($report->isSuccess()):
		     $results[] = "Message sent successfully for subscription {$endpoint}";
		else:
		     $results[] = "Message failed to sent for subscription {$endpoint}: {$report->getReason()}";
		endif; 
	endforeach;
	return $results;
}

function createVapidKeys() {
	exec( "generate_vapid_keys.sh", $reply );
	return $reply;
	return false;
}

