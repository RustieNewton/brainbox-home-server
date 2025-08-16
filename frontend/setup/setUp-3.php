<?php 
/*
	* 3rd UI page for first time setup
	* no nav bar and no header
*/

include $_SERVER["DOCUMENT_ROOT"] . '/htmlHeader.php';

$tzlist = DateTimeZone::listIdentifiers(DateTimeZone::ALL);
$tzOptionList = "";
foreach($tzlist as $tz) {
	$tzOptionList .= "<option value=\"$tz\" >$tz</option>";
}
#PHP CAN FIND LOCAL TIME I THINK ................

?>

<div class="w3-center colour1 textcolour5">

	<div id="brain-icon" >
		<i class="fas fa-brain"></i>
	</div>

	<div class="w3-center w3-xlarge">
	<form action="/setUp-4.php" method="POST" >
		<p>Create a new user</p>  
		<p>If there will be more than one user in your household, create one for each person. Their password will be the word 'password'.  
		When they first log in they will be asked to change it.</p>

		<div id="usernames">
			<input name="username[]" type=text placeholder="New user name" />
		</div>
		<div class="w3-btn colour2 textcolour5" onclick="addUsername('usernames')">Add another</div>

		<p>Your server needs to know where it is</p>
		<input name="serverLocation" type=text placeholder="postal address where server is" />
		<input name="serverPostcode" type=text placeholder="postcode where server is" />

		<input name="latLong" type=text placeholder="latitude and longitude" />

		<p>Your server needs to know what local time to use</p>
		<select name="localTime" >
			<?= $tzOptionList ?>
		</select>

		<p>Set a default search engine.</p>
		<select name="searchEngine" >
			<option selected value="DuckDuckGo">DuckDuckGo</option>
			<option value="Google">Google</option>
			<option value="Ecosia">Ecosia</option>
		</select>
		<p>You need an internet address (IP address)</p>
		<input name="serverIP" type=text placeholder="for example 84.154.206.44" />
		
		<p>You need an internet address (domain name)</p>
		<input name="serverDomain" type=text placeholder="for example Doe.home" />

		<p>If you have a voip telephone, put it in here</p>
		<input name="voipServer" type=text placeholder="VOIP server address" />
		<input name="voipUser" type=text placeholder="VOIP user name" />
		<input name="voipPwd" type=text placeholder="VOIP password" />

		<button type="submit" class="w3-btn colour2 textcolour3" >Next</button>

	</form>
	</div>

</div>
<script>
/*add a new input for another user in setUp-3  */
function addUsername(divToWriteTo) {

	var newdiv = document.createElement('div');
	newdiv.innerHTML = "<input name='username[]' type='text' placeholder='new username here' />";
	document.getElementById(divToWriteTo).appendChild(newdiv); 	
}

</script>


