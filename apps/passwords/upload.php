<?php
/*
* <!-- #################################  passwords inputs ######################################### -->

*/
include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader">
		<i class="fa fa-key "></i>  Upload passwords manually
	</div> 

	<div class="subTitleHeader" > 
		<a href="index.php">Go back</a>
	</div>

	<main id="main"  >

		<form>
			<div class="passwordInputRow">
				<input type="url" name="url[]" placeholder="Website address" required />
				<input type="text" name="userName[]" placeholder="Website user name" required />
				<input type="text" name="pwd[]" placeholder="Website password" required />
			</div>
			<button class="inputBtn colour2 textcolour5">+</button>
		</form>

		<button id="addRow" class="bb-btn colour4 textcolour5">Another password?</button>

	</main>
</section>
<script>
var addRow = document.querySelector('#addRow');
addRow.addEventListener('click', addARow);

function addARow() {
	//get form into the script
	var objTo = document.getElementById('manualPasswords') //nb no semi-coln
	//create new div for new inputs
	var newdiv = document.createElement("div");
	//get all input rows into node list to count them
	var inputRows = document.querySelectorAll('.passwordInputRow');
	//count them and get n = count+1
	var n = inputRows.length + 1;
	//set id=n  and class=passwordInputRow
	newdiv.setAttribute("id", n);
	newdiv.setAttribute("class", "passwordInputRow");
//	alert('the next row number will be '+ n);
	//write new div contents
	newdiv.innerHTML = '<div><input type="url" name="url[]" placeholder="Website address" required /><input type="text" name="userName[]" placeholder="Website user name" required /><input type="text" name="pwd[]" placeholder="Website password" required /><button onclick="deleteRow('+n+')">x</button></div>';
	//add new div to form	
	objTo.appendChild(newdiv);
}

function deleteRow(id) {
	var divToRemove = document.getElementById(id);
	divToRemove.remove();
} 
</script>

<script src="passwords.js"></script>

<?php 
 include $webUIRoot .  "footer.php";
?>