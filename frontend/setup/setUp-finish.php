<?php 
/*
	* final UI page for first time setup
	* no nav bar and no header
*/

include $_SERVER["DOCUMENT_ROOT"] . '/htmlHeader.php';
//need to incl the ini file /etc/brainbox/brainbox.ini

$tzlist = DateTimeZone::listIdentifiers(DateTimeZone::ALL);
$tzOptionList = "";
foreach($tzlist as $tz) {
	$tzOptionList .= "<option value=\"$tz\" >$tz</option>";
}
#PHP CAN FIND LOCAL TIME I THINK ................

?>

<section class="top-section w3-center colour1 textcolour5">

	<div id="brain-icon" >
		<i class="fas fa-brain"></i>
	</div>
	<div class="w3-center w3-xlarge">
		<p>Create a new user</p>  
		<p>If there will be more than one user in your household, create one for each person.</p>
		<input name=username[] type=text placeholder="New user name" />
		<input name=password[] type=text value="password" readonly /> 
	add another button
		<p>Your server needs to know where it is</p>
		<input name=ServerAddr type=text placeholder="Street address and postcode" />
		<p>nb street address will parse postcode, and generate a latlong, and local time?</p>

		<p>Your server needs to know what local time to use</p>
		<select name=localTimeZone >
			<?= $tzOptionList ?>
		</select>
	</div>
</section>

<section class="top-section w3-center colour1 textcolour5">

		<p>Set a default search engine.</p>
		<select name=searchEngine >
			<option selected value="DuckDuckGo">DuckDuckGo</option>
			<option value="Google">Google</option>
			<option value="Ecosia">Ecosia</option>
			<option value="engine4">engine4</option>
			<option value="engine5">engine5</option>
		</select>

		<p>If you have a voip telephone, put it in here</p>
		<input name=voipServer type=text placeholder="VOIP server address" />
		<input name=voipUser type=text placeholder="VOIP user name" />
		<input name=voipPassword type=text placeholder="VOIP password" />

		<p><a class="w3-btn colour2 textcolour3" href="/setUp-4.php">Next</a></p>
	</div>

</section>
