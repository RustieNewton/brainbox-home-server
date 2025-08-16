<?php 
/*
	* UI page for search input , navigation and some help
	* cookie lastQuery saves the users' last search query if they are timed out but don't know it when they send the req
*/

include $_SERVER["DOCUMENT_ROOT"] . '/header.php';
include $_SERVER["DOCUMENT_ROOT"] . '/htmlHeader.php';
include $_SERVER["DOCUMENT_ROOT"] . '/navBar.php';

(isset($_COOKIE['q'])) ? 
	$lastQuery = $_COOKIE['q'] : 
	$lastQuery = "";

//delete query cookie
setcookie("q", "", time()-10);

?>

<!-- content section, only one for index page LEFT w3-center for now, don't know how to center divs without it WILL BE SORTED WITH GRID -->
<section class="top-section w3-center">

	<div id="brain-icon" >
		<!--<img src=/images/rainboxBrain.jpg height="150" width="150" />-->
		 <i class="fas fa-brain textcolour5" ></i>
	</div>

	<div class="search-form">
		<form action="/searchProcess.php" method="GET" autocomplete="off" >
		<div class="autocomplete">
			<input type="text" id="searchBox" name="q" value="<?= $lastQuery ?>" required />
		</div>	
		<div>
			<button type="submit" id="searchButton" >Search BrainBox</button>
		</div>
		</form>
	</div>

	<div>
		<button class=w3-btn onclick=toggleModal('help-hint') >How do I use it?</button> 
	</div>

</section>


<!-- HELP Modal -->
<div id="help-hint" class="w3-modal">
	<div class="w3-modal-content bb-animate-top">
		<div class="w3-container colour3"> 
			<span onclick="toggleModal('help-hint')" class="w3-button w3-display-topright">&times;</span>
			<h4>How to use it</h4>
		</div>
		<div class="inputForm w3-center">
		<p>write in the box or click the brain and speak</p>
		<p>try something like "How do I use brainbox?"</p> 
		<p>or "what can I do?"</p>

		</div>
	</div>
</div>

<script>
var clickBrain = document.querySelector('#brain-icon');
clickBrain.addEventListener('click', sayYourThing);
/*NEED TO 
	OPEN A WEBSOCKETS CONNECTION TO BRAINBOX, 
	CAPTURE USER SPEECH, 
	POST IT AS A BLOB TO SERVER, 
	WAIT FOR TEXT TO COME BACK THEN 
	PASTE IT INTO SEARCH BOX
*/	
window.onkeydown = startSearching;
//the auto complete function is taken from w3 schools example
//https://www.w3schools.com/howto/howto_js_autocomplete.asp
function autocomplete(inp, arr) {

  /*the autocomplete function takes two arguments,
  the text field element and an array of possible autocompleted values:*/
  var currentFocus;
  /*execute a function when someone writes in the text field:*/
  inp.addEventListener("input", function(e) {
      var a, b, i, val = this.value;
      /*close any already open lists of autocompleted values*/
      closeAllLists();
      if (!val) { return false;}
      currentFocus = -1;
      /*create a DIV element that will contain the items (values):*/
      a = document.createElement("DIV");
      a.setAttribute("id", this.id + "autocomplete-list");
      a.setAttribute("class", "autocomplete-items");
      /*append the DIV element as a child of the autocomplete container:*/
      this.parentNode.appendChild(a);
      /*for each item in the array...*/
      for (i = 0; i < arr.length; i++) {
        /*check if the item starts with the same letters as the text field value:*/
        if (arr[i].substr(0, val.length).toUpperCase() == val.toUpperCase()) {
          /*create a DIV element for each matching element:*/
          b = document.createElement("DIV");
          /*make the matching letters colour: colour4 in my scheme*/
          b.innerHTML = "<span style='color:#448D76;font-weight:bold'>" + arr[i].substr(0, val.length) + "</span>";
          b.innerHTML += arr[i].substr(val.length);
          /*insert a input field that will hold the current array item's value:*/
          b.innerHTML += "<input type='hidden' value='" + arr[i] + "'>";
          /*execute a function when someone clicks on the item value (DIV element):*/
          b.addEventListener("click", function(e) {
              /*insert the value for the autocomplete text field:*/
              inp.value = this.getElementsByTagName("input")[0].value;
              /*close the list of autocompleted values,
              (or any other open lists of autocompleted values:*/
              closeAllLists();
          });
          a.appendChild(b);
        }
      }
  });
  /*execute a function when user presses a key on the keyboard:*/
  inp.addEventListener("keydown", function(e) {
      var x = document.getElementById(this.id + "autocomplete-list");
      if (x) x = x.getElementsByTagName("div");
      if (e.keyCode == 40) {
        /*If the arrow DOWN key is pressed,
        increase the currentFocus variable:*/
        currentFocus++;
        /*and and make the current item more visible:*/
        addActive(x);
      } else if (e.keyCode == 38) { //up
        /*If the arrow UP key is pressed,
        decrease the currentFocus variable:*/
        currentFocus--;
        /*and and make the current item more visible:*/
        addActive(x);
      } else if (e.keyCode == 13) {
        /*If the ENTER key is pressed, prevent the form from being submitted,*/
        e.preventDefault();
        if (currentFocus > -1) {
          /*and simulate a click on the "active" item:*/
          if (x) x[currentFocus].click();
        }
      }
  });
  function addActive(x) {
    /*a function to classify an item as "active":*/
    if (!x) return false;
    /*start by removing the "active" class on all items:*/
    removeActive(x);
    if (currentFocus >= x.length) currentFocus = 0;
    if (currentFocus < 0) currentFocus = (x.length - 1);
    /*add class "autocomplete-active":*/
    x[currentFocus].classList.add("autocomplete-active");
  }
  function removeActive(x) {
    /*a function to remove the "active" class from all autocomplete items:*/
    for (var i = 0; i < x.length; i++) {
      x[i].classList.remove("autocomplete-active");
    }
  }
  function closeAllLists(elmnt) {
    /*close all autocomplete lists in the document,
    except the one passed as an argument:*/
    var x = document.getElementsByClassName("autocomplete-items");
    for (var i = 0; i < x.length; i++) {
      if (elmnt != x[i] && elmnt != inp) {
        x[i].parentNode.removeChild(x[i]);
      }
    }
  }
  /*execute a function when someone clicks in the document:*/
  document.addEventListener("click", function (e) {
      closeAllLists(e.target);
  });
}

/* function to retrieve auto suggest list from brainbox and save it to client memory */
function checkForAutoSuggestList() {

	//if not set yet, set it
	if(localStorage.getItem('autoSuggest') === null) {
		x = new XMLHttpRequest(); //// Usual mix-and-matching for x-browse
		x.onreadystatechange = function() {
			if (this.readyState == 4 && this.status == 200) {
				// Save Data in Local Storage
				//the responseText is a string in this case, even tho php header is json, and json encoded
				//no need to JSON.stringify(this.responseText), leads to error
				localStorage.setItem('autoSuggest', this.responseText); 			
			}
		};
		x.open("GET","/getServerDatalist.php", true);
		x.setRequestHeader('Content-Type', 'application/json');
		x.send();
	} 
}

checkForAutoSuggestList();
/*initiate the autocomplete function on the "myInput" element, and pass along the autoSuggest array as possible autocomplete values:*/
var autoSuggest = JSON.parse(localStorage.getItem('autoSuggest'));
autocomplete(document.getElementById("searchBox"), autoSuggest);


</script>

<?php 
	include $_SERVER["DOCUMENT_ROOT"] . '/footer.php';
?>

