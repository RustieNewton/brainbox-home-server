const restoreBtn = document.getElementById('restore-data');
const dbSelect = document.getElementById('db-select');
const tbSelect = document.getElementById('tb-select');
const dateSelect = document.getElementById('date-select');

async function initApp() {

  	createCSSlinks( "export.css" ); //if nec

	document.title = "Recover data";

	//write a list of dates for the previous 14 days
	writeDateSelect();

	//create a list of databases
	await writeDbSelectList();

	// add choose and "all" options to tables select
	writeChooseOption( tbSelect ); //hs.js

	// add listeners
	restoreBtn.addEventListener('click', restoreDataFromDate );
	dbSelect.addEventListener('change', updateTables ); //select a db => fetch related tables

	// make the UI visible
	userInterface.classList.remove("hidden");

	console.debug("recoverData.js loaded");
}
function writeDateSelect() {
    const container = dateSelect; // assumes `dateSelect` is a reference to your <select>
    writeChooseOption(container); // your custom function, assumed to add a placeholder option

    const today = new Date();

    for (let i = 0; i < 14; i++) {
        const date = new Date(today);
        date.setDate(today.getDate() - i);

        const yyyy = date.getFullYear();
        const mm = String(date.getMonth() + 1).padStart(2, '0'); // months are 0-indexed
        const dd = String(date.getDate()).padStart(2, '0');

        const value = `${yyyy}-${mm}-${dd}`;

        let label;
        if (i === 0) {
            label = "Today";
        } else if (i === 1) {
            label = "Yesterday";
        } else {
            const day = date.getDate();
            const monthName = date.toLocaleString('default', { month: 'long' });
            label = `${day} ${monthName}`;
        }

        const option = document.createElement("option");
        option.value = value;
        option.textContent = label;

        container.appendChild(option);
    }
}
async function restoreDataFromDate() {
	if(debugging) console.info("running restoreDataFromDate() function");
	
	//get user choices from UI (will be a string or 99)
	const dbSelected = dbSelect.value;
	const tbSelected = tbSelect.value;
	const dateSelected = dateSelect.value;	
	/*
		logic
		if tbSelected == 0 return error "choose a table"
		if tbSelected == 99 they selected All which is not avail yet, leave in for now
		if dbSelected == 0 return error "choose a db"
		if dateSelect == 0 return error choose a date
	*/
	if( tbSelected == 99 ) {
		alert("You can't restore all tables at once right now, choose a particular table");
		return;
	}
	if( isInvalidInput( dbSelect ) ) return;
	if( isInvalidInput( tbSelect ) ) return;
	if( isInvalidInput( dateSelect ) ) return;



	if(debugging) console.info("running restoreDataFromDate() function", {dbSelected,tbSelected,dateSelected});
	var serverData = new Object();
	serverData.command = "restore-data-from-date";
	serverData.db = dbSelected;
	serverData.tb = tbSelected;
	serverData.date = dateSelected;
	const json = await sendFormData( ep, serverData );
	if( json.errors == "none"){
		showSnackBar( "Recovery was a success. You are amazing", 3);
	} else {
		showSnackBar( "something went wrong, check the logs", 3);
		console.error(json);
	}
}