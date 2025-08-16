<?php 

	/*
		SSE server sent events could keep browser up to date with notifications from the server
		birthdays
		cashflow warnings, you're out of money, an unusual transaction occured, your id has been stolen
		utility warnings 
			sudden heating oil loss, leak or stolen, or broken sensor
		you've used shedloads of data on your broadband connection
		you've missed a telephone call
		grocery warnings, you're nearly out of marmite
		your immersion heater is buggered


		whole page will be a grid structure as follows 
		<div id=grid-wrapper>
			<nav >  </nav>
			<section id=1 > </section>
			<section id=2 > </section> etc
			<footer > </footer>
		</div>
*/


	//if logged in locally say so in the title bar
	($_SESSION['insideLAN'] === true) ? 
		$loggedLocally = 'You are connected inside your home' : 
		$loggedLocally = 'You are connected outside your home';
?>

<body>
<div class="grid-wrapper">
<!-- logo + buttons + search box in that order, to display well on phone screen -->

<nav class="nav-bar">

	<!--  display search box and button on the next line on a phone, but not on index page -->
	<a href="/index.php" ><span id="brainbox-logo">BrainBox</span></a>
	<?php
	if($_SERVER['PHP_SELF'] != '/index.php'):
	echo "
	<input type=\"search\" form=\"navSearchForm\" id=\"nav-search-input\" name=\"q\" placeholder=\"Search ...\" autoComplete=\"off\" required />
	<button id=\"navSearchBtn\" id=\"nav-search-btn\" form=\"navSearchForm\" ><i class=\"fa fa-search textcolour4\" ></i></button>";
	endif;
	?>
	<!-- menu items on the right -->
	<span id="loggedLocallyFlag" ><?= $loggedLocally ?></span>
	<span id="navbar-menu-btn"><i class="fa fa-bars"> MENU </i></span>
	<span id="navbar-notif-bell" onclick="notif_open()" ><i class="far fa-bell-slash" ></i></span>
</nav>
<!-- menu navigation here -->
<div class="w3-modal"  id="mySidebar">
	  <button class="menu-bar-item" id="close-dropdown-menu" >Close &times;</button>
	  <a href="/apps.php" class="menu-bar-item"><i class="fa fa-th fa-fw"></i> Apps on the box</a>
	  <a href="/usersLanding.php" class="menu-bar-item"><i class="fas fa-user fa-fw" ></i> Users on the box</a>
	  <a href="/tools.php" class="menu-bar-item"><i class="fa fa-cog fa-fw" ></i> Tweak the box</a>
	  <a href="/dustbin.php" class="menu-bar-item"><i class="fa fa-trash-alt fa-fw" ></i> Dustbin</a>
	  <a href="/signOut.php" class="menu-bar-item"><i class="fas fa-sign-out-alt fa-fw" ></i> Sign out</a>
</div>

<!-- notifications element here POPULATE FROM DB  -->
<div class="w3-modal" id="navbar-notif-menu">
  <button class="w3-bar-item " id="notif-close-btn" >Close &times;</button>
	<ul class="notification">
		<span><li>a reminder</li></span>
		<span><li>another reminder</li></span>
	</ul>	  
</div>

<script>
// show or hide CONNECTION info ie inside your home or outside
var navbarMenuBtn = document.querySelector('#navbar-menu-btn')
var mySidebar = document.querySelector('#mySidebar')
var closeDropdownMenu = document.querySelector('#close-dropdown-menu')
navbarMenuBtn.addEventListener('click', function() {
	mySidebar.style.display = 'block'
})
closeDropdownMenu.addEventListener('click', function() {
	mySidebar.style.display = 'none'
})

navbarMenuBtn.addEventListener('click', function() {
	mySidebar.style.display = 'block'

})

var navbarNotifBell = document.querySelector('#navbar-notif-bell')
var navbarNotifMenu = document.querySelector('#navbar-notif-menu')
var notifCloseBtn = document.querySelector('#notif-close-btn')
navbarNotifBell.addEventListener('click', function() {
	navbarNotifMenu.style.display = 'block'
})
notifCloseBtn.addEventListener('click', function() {
	navbarNotifMenu.style.display = 'none'
})


</script>

<!-- form to submit questions and commands  -->
<form id="navSearchForm" method="GET" action="/searchProcess.php"></form>

