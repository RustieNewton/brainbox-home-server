<?php 
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";


//read addressbook for emails, write a datalist 
$emailList = getEmailAddresses();
$newList = getTagList(0);

?>
<form action="/emailList-2.php" method="POST">
<!-- what? input area -->
<div class="w3-container inputForm" >
<div><strong>1. What?</strong></div>

<div>      	
	 <select class="w3-select" onchange="display2(this,'tag1','search');">
	   <option value="" selected>All emails</option>	
	   <option value="tag1">Category search</option>		
	   <option value="search">Word search</option>
	 </select>
	 	
</div>

<div id="tag1" style="display: none;">
	<legend>Category?</legend> <!-- nb newList name is tag1 not category  -->
	<?= $newList ?>
		
</div>

<div id="search" style="display: none;">
	<legend>Search for this word:</legend>
	<input name="searchString" type="text" class="w3-input" placeholder= "Find this word" >
      
</div>

<!-- when  #########################################################################  -->
<div><strong>2. When?</strong></div>

<div>      
	
	 <select class="w3-select" onchange="display2(this,'fixed','between');">
	   <option value="none" disabled selected>Choose</option>
	   <option value="fixed">Fixed time</option>	
	   <option value="between">Between 2 dates</option>	
	 </select>
	 	
</div>

<div id="fixed" style="display: none;">      	
	<select name="period">
	  <option value="" selected>None</option>
	  <option value="0">Today</option>
	  <option value="3">Last 3 days</option>
	  <option value="7">Last 7 days</option>
	  <option value="31">Last month</option>
	</select>	 	
</div>

<div id="between" style="display: none;">
	<span><input type="text" name="startDate" class="tcal" placeholder="Start date" value="" /></span>
	<span><input type="text" name="endDate" class="tcal" placeholder="End date" value="" /></span>
</div>

<!-- who?  #########################################################################  -->
<div><strong>3. Who?</strong></div>

<div>
	 <select class="w3-select" onchange="display1(this,'choose');">
	   <option value="" disabled selected>Everyone</option>
	   <option value="choose">Select email</option>	
	 </select>	 	
</div>

<div id="choose" style="display: none;">
	<input name="fromEmail" class="w3-input" list="emailList" placeholder="Type email" />      
</div>

<div><button class="w3-btn w3-round-large w3-pink" type="submit"><i class="fa fa-check"></i></button></div>

</div>
</form>
 
<script type="text/javascript">
function display2(obj,id1,id2) {
txt = obj.options[obj.selectedIndex].value;
document.getElementById(id1).style.display = 'none';
document.getElementById(id2).style.display = 'none';
if ( txt.match(id1) ) {
document.getElementById(id1).style.display = 'block';
}
if ( txt.match(id2) ) {
document.getElementById(id2).style.display = 'block';
}
}

function display1(obj,id1) {
txt = obj.options[obj.selectedIndex].value;
document.getElementById(id1).style.display = 'none';
if ( txt.match(id1) ) {
document.getElementById(id1).style.display = 'block';
}
}

</script>

<?php 
include './footer.php';
echo $emailList;
?>
