/*
    add.js to support add.php
*/

//clicks
document.addEventListener('click', async e => {
    //add new person
    if( e.target.id =='add-person') {
        await addPerson();
    }
    //add new address data
    if( e.target.id =='add-data') {
        addAddressDataElems();
        //scroll to the select list for the new data
        //get the last child of the div id=deidre
        document.querySelector('#deidre').scrollIntoView();
    }
    if( e.target.id =='remove-data-item') {
        removeAddressDataElems(e.target);
    }
});

async function initApp() {

  createCSSlinks( cssUrl );

  //set the title
  document.title = "Add contact"

  //fetch all relationships
  relationshipsData = await fetchAllRelationships(); //common.js
  //save data (for modals )
  for( var i=0; i<relationshipsData.length; i++ ) {
    var container = document.querySelector('#relationships-select');
    writeRelOptions( relationshipsData[i], container );
  }

  //fetch data from url
  params = getUrlData();
  
  if( params.personName && params.personName != 'false' ) { //nb false is a str 
    //stick it in the input box
    document.querySelector('#person-name').value = params.personName;
  }

  //get labels 
  //wait a bit, apache doesn't like being pestered
  await sleep(1000);
  if(debugging == 2) console.debug('fetching address labels' )
  labelsObj = await fetchLabels();
  if(debugging == 2) console.debug('got some labels ', labelsObj );

}

async function addPerson() {

    if(debugging == 2 ) console.debug('trying to add a new person')
    //validate
    if( isInvalidInput( document.querySelector('#person-name') ) ) return;
    if( isInvalidInput( document.querySelector('#relationships-select') ) ) return;

    //send  data
	  var serverData = new Object();
    serverData.command = "add-person";
    serverData.personName =document.querySelector('#person-name').value;
    serverData.relationshipID = document.querySelector('#relationships-select').value;

    //LOOP the address datapoints
    //fetch all parent elem of the address data, class=address-data
    let divs = document.querySelectorAll('.address-data')
    //create an arr of data from the inputs (a select elem, and an input elem)
    data = [];
    for( var i=0; i<divs.length; i++ ) {
      if( debugging == 2 ) console.debug("key is ", divs[i].querySelector('select').value );
      if( debugging == 2 ) console.debug("value is ", divs[i].querySelector('input').value );
      //nb we need to strip out commas, especially from "Postal address" data
      //push the key and values in each pair of select and input elements to an array of contact data
      data.push( [ divs[i].querySelector('select').value, divs[i].querySelector('input').value.replace(/,/g, " ").replace(/\s\s/g, " ") ] );
    }
    serverData.data = data;
    if( debugging == 2 ) console.debug('sending this data ', serverData );

	var json = await sendFormData( epUrl, serverData );
	if( json.errors == 'none' ) {
        var message = `
      <h4>Contact added</h4>
      <button onclick="goToSelf()" >Add another</button>
      <button onclick="goToAppHome()" >People</button>
      <button onclick="goToBbxHome()" >Finished</button>`
		showFinish(message); //clear main and add styled message
	} 
	else {
		console.debug(json);
		showSnackBar("Error adding person", 3);
	}
}
