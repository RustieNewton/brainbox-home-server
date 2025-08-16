const copyBtn = document.getElementById('copy-data');
const dbSelect = document.getElementById('db-select');
const tbSelect = document.getElementById('tb-select');
const formatSelect = document.getElementById('format-select');

async function initApp() {

  	createCSSlinks( "export.css" ); //if nec

	document.title = "Export data";

	//write the data format select list
	writeFormatSelect();

	//create a list of databases
	await writeDbSelectList();

	// add choose and "all" options to tables select
	writeChooseOption( tbSelect ); //hs.js
	writeAllOption( tbSelect ); // this file

	// add listeners
	mountBtn.addEventListener('click', mountUSB );
	unmountBtn.addEventListener('click', unmountUSB );
	copyBtn.addEventListener('click', copyDbToUsb );
	dbSelect.addEventListener('change', updateTables ); //select a db => fetch related tables

	// make the UI visible
	userInterface.classList.remove("hidden");

	console.debug("exportData.js loaded");
}
function writeFormatSelect() {
	if(debugging) console.info("running writeDbSelectList function");
	let formats = ["sql","csv"];
	let container = formatSelect; //const
	writeChooseOption(container);
	formats.forEach((format) => {
		const option = document.createElement("option");
		option.value = format;
		option.textContent = format;
		container.appendChild(option);
	});
}
async function copyDbToUsb () {
	if(debugging) console.info("running copyToUsb function");
	/*
		logic
		if tbSelected == 99 the user has selected to copy all tables from db
		if tbSelected == 0 return error "choose a table or All"
		if dbSelected == 0 return error "choose a db"
		if formatSelect == 0 return error choose a format
	*/
	if( isInvalidInput( dbSelect ) ) return;
	if( isInvalidInput( tbSelect ) ) return;
	if( isInvalidInput( formatSelect ) ) return;

	//get user choices from UI (will be a string or 99)
	const dbSelected = dbSelect.value;
	const tbSelected = tbSelect.value;
	const formatSelected = formatSelect.value;

	if(debugging) console.info("running copyToDbUsb function", {dbSelected,tbSelected,formatSelected});
	if( tbSelected == 99 ) {
		const json = await copyAllTables( dbSelected, formatSelected );
		if( json.errors == "none"){
			showSnackBar( "Success. You are amazing", 3);
		} else {
			showSnackBar( "something went wrong, check the logs", 3);
			console.error(json);	
		}
	} else {
		const json = await copyOneTable( dbSelected, tbSelected, formatSelected );
		if( json.errors == "none"){
			showSnackBar( "Success. You are amazing", 3);
		} else {
			showSnackBar( "something went wrong, check the logs", 3);
			console.error(json);
		}
	}
}
async function copyAllTables ( dbSelected, formatSelected ) {
	if(debugging) console.info("running copyAllTables function",{dbSelected,formatSelected});

	var serverData = new Object();
	serverData.command = "copy-all-tables";
	serverData.db = dbSelected;
	serverData.format = formatSelected;
	if (debugging) console.log("sending this data", serverData );
	return json = await sendFormData( ep, serverData );
}
async function copyOneTable ( dbSelected, tbSelected, formatSelected ) {
	if(debugging) console.info("running copyOneTable  function", {dbSelected,tbSelected,formatSelected});

	var serverData = new Object();
	serverData.command = "copy-one-table";
	serverData.db = dbSelected;
	serverData.tb = tbSelected;
	serverData.format = formatSelected;
	if (debugging) console.log("sending this data", serverData );
	return json = await sendFormData( ep, serverData );
}
