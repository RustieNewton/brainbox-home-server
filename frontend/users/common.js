/*
	some constants and common functions for user tables
*/
// rewrite this stuff, please
var emailName = document.querySelector('#email-name')
var emailDisplayName = document.querySelector('#email-display-name')
var calendarName = document.querySelector('#calendar-name')
const epUrl = "ep.php";
var serveruserID;

//handle nav buttons after acton is finished
document.addEventListener('click', async e => {
    if( e.target.id == "finished") {
        document.location.href = "/index.php";
    }
    if(e.target.id == "manage") {
        document.location.href = "index.php";
    }
    if( e.target.id == "another") {
        document.location.reload();
    }
});

//report success
function showFinish(message) {
	//nb there is a finish container class used in accounts, USE IT
	document.querySelector('#main').innerHTML = `
	<div class="finished-container">
    <div>${message}</div>
    <div><button id="finished">Finished</button></div>
    <div><button id="manage" >Manage users</button></div>
	<div><button id="another" >Do it again</button></div>
	</div>`
}