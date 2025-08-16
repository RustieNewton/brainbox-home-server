/*
    people.js
    for peopleApp.php
*/

//search
document.querySelector('#search-input').addEventListener('keyup', async e => {

        //follow typing in the search bar, use groceries example
        if(debugging == 2) console.debug('key is  ', e.key )

        //don't do owt if backspace = keyCode 8 , delete keyCode 46, space keyCode 32
        if( e.key == 'backspace' || e.key == 'delete' ) return

        //or search str less than 3 or more than 10, 
        //search after every 2 letters entered
        if( e.target.value.length >= 3 &&  e.target.value.length < 10 ) {
          if( e.target.value.length % 2 == 0 ) {
            await displaySearchedItems( e.target.value )
          } 
        }
});
//select list change
document.addEventListener('change', async e => {

  //display all contacts with selected relationship when on search/display page peopleApp.php
  if( e.target.id == 'relationships-select') {
      //get id
      var id = e.target.value;
      var data = await fetchPeopleByRelationship(id);
      if(data.length > 0 ) {
        //empty list
        removeChildren( document.querySelector('#items-container'));
        //write results
        data.forEach(createPeopleItem);
      } else {
        reportEmptyList(); //common.js
      }
  }

  //changing relationship in the modal
  if( e.target.id == 'modal-relationships-select') {

    //prepare POST data
    formData = new FormData()
    formData.append('command', 'update-relationship-name' )
    formData.append('relationshipName', e.target.options[ e.target.selectedIndex ].textContent )
    formData.append('relationshipID', e.target.value )
    
    const res = await fetch( epUrl, {
      method: 'POST',
      body: formData
    });
    if( res.ok ) {
      const json = await res.json();
      //write data to html
      if( json.errors == "none") {
        console.log('no errors', json)
        personObj.relationshipID = e.target.value
        personObj.relationshipName = e.target.options[e.target.selectedIndex].text
        //rewrite the span with the new relationship data
        console.debug('updating span with this data ', personObj )
        updateItem( personObj )
        showSnackBar("Relationship updated", 3 )

      } else {
        //we have json.errors to show
        //json.errors to handle
        console.log('some kind of error ', json.errors )
        showSnackBar("error fetching", 3 )
      }
    } 
    else {
      const text = await res.text()
      console.log('raw response is ',text)
    }
  }
  //add some data to address data input when user selects 
  if( e.target.classList.contains('label-select') ) {
	console.debug('trying to add data to the address input')
      //add data to the following input element
      let label = e.target.value  //ie Alias name, Post nomials, email etc
	console.debug('the label is ', label )
      //get next element
      let elem = e.target.nextElementSibling
      //add the label data
      elem.setAttribute('data-label', label )
	console.debug('the address input elem is ', elem )

  }

});
//clicks
document.addEventListener('click', async e => {

  //show modal button
  if(e.target.classList.contains('openModalBtn')) {

    //get person data
    personObj = {}
    //get personID from prev elem
    //nb the approach is to save people tb data to the element (4 datapoints) and then coll data from ep
    personObj.personID = e.target.previousElementSibling.dataset.personId;
    personObj.relationshipID = e.target.previousElementSibling.dataset.relationshipId;
    personObj.personName = e.target.previousElementSibling.dataset.personName;
    personObj.relationshipName = e.target.previousElementSibling.dataset.relationshipName;

    var serverData = new Object();
    serverData.command = "fetch-data-by-person";
    serverData.personID = personObj.personID;
    var json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      if(debugging ==2 ) console.log("using this data ", json.data);
      var modalHTML = writeModalHTML(json.data);
      //add listeners and such
      createModal( modalHTML, personObj );

    } 
    else {
      console.error(json.errors);
      showSnackBar("Error fetching data", 3);
    }
  }
  //delete existing address data from server and UI
  if( e.target.classList.contains('addressDelBtn') ) {
    await deleteDataItem( e.target );	//arg e = the clicked elem
  }
  //remove a newly added data item from UI
  if( e.target.id =='remove-data-item') {
    removeAddressDataElems( e.target ); // common.js
  }
  //nav to add contact page
  if(e.target.id == "goto-add" ) {

	    //open the new page
	    window.location.href= `add.php`
	
  }
  
});

async function initApp() {

  createCSSlinks( cssUrl );

  //set the title
  document.title = "People";

  //clear search input
  clearSearchInput(document.querySelector('#search-input'));

  //get address data labels 
  labelsObj = await fetchLabels();
  if(debugging == 2) console.debug('got some labels ', labelsObj );
  //groups and permissions relates only to relationship categories, all people belong to a relationship
  //and the user owns a relationship and shares and sets permissions for others
  // //get some groups
  // await sleep(700);
  // groupsHTML = await getGroups();
  
  // //write some group permissions html
  // permissionsHTML = writePermissionsOptions();

  //fetch all relationships
  relationshipsData = await fetchAllRelationships(); 
  //render relationships data to select list
  for( var i=0; i<relationshipsData.length; i++ ) {
    var container = document.querySelector('#relationships-select');
    writeRelOptions( relationshipsData[i], container );
  }

  //fetch data from url
  params = getUrlData();

  if( params ) {
    //pass data to global person obj
    //FIXME I dont know if all of these are going to be passed to the prog
    personObj.personID = params.personID;
    personObj.personName = params.personName;
    personObj.required = params.required; //FIXME what are the values? 1 or 0
    personObj.relationshipID = params.relationshipID;
    personObj.relationshipName = params.relationshipName;
    //we want a partic person and partic data
    if( params.required ==1 && params.personID > 0 ) {
      console.info("trying to fetch required particular data")
      //we have a named person and a required field 
      //fetch the data
      let obj = new Object()
      obj.command = "fetch-by-id-with-required";
      obj.personID = personObj.personID;
      obj.required = personObj.required;
      const json = await sendFormData( epUrl, obj );
      if( json.errors == 'none' ) {
        //write the results to html
        //we need to tailor output for required data (telephone, address, email )
        //json.data may have more than 1 row
        console.log(json)
        document.querySelector('#items-container').innerHTML =createDetailedItem( personObj, json.data ) ;
      } 
      else if (json.errors =='no results' ) {
        console.info('no results for required adress info, showing person record')
        document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');      
      }
    }
    //we want partic person only
    if( params.required == 0 && params.personID > 0 ) {
      //we have identified a person but no address detail
      //fetch the data
      let obj = new Object()
      obj.command = "fetch-by-id";
      obj.personID = personObj.personID
      const json = await sendFormData( epUrl, obj );
      if( json.errors == 'none' ) {
        //write the results to html
        createPeopleItem( json.data[0] );
        //document.querySelector('#items-container').innerHTML = json.data.map( createItem ).join('\n');      
      }
    }
    //FIXEM handle inconsistent url data, ie personID but no required flag

    //we have been passed a name, and not a number
    if( personObj.personName ) {
      displaySearchedItems( personObj.personName );
    }
  }
}
//display items matching search string
async function displaySearchedItems( q ) {
  var serverData = new Object();
  serverData.command = "search-people";
  serverData.q = q;
  var json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    if( json.data.length > 0 ) {
      //empty list
      removeChildren( document.querySelector('#items-container'));
      //write results
      json.data.forEach(createPeopleItem);
    }
  } 
}
async function fetchPeopleByRelationship(id) {
    //load items for selected list
    var serverData = new Object();
    serverData.command = "fetch-people-by-relationship";
    serverData.relationshipID = id;
    var json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      return json.data;
    } 
    else {
          console.error(json.errors);
          showSnackBar("Error fetching data", 3);
    }
}
async function updatePerson() {
  var serverData = new Object();
  serverData.command = "update-data";
  serverData.personID = personObj.personID;
  serverData.personName = document.querySelector('#person-name').value; //only needed for serverside logging
  serverData.relationshipID =document.querySelector('#modal-relationships-select').value;
  //nb relationship name is not req for db, only to update the UI on success
  serverData.relationshipName = document.querySelector('#modal-relationships-select').options[document.querySelector('#modal-relationships-select').selectedIndex].innerText;
  serverData.oldData = [];
  serverData.newData = [];

  //get all existing address data inputs into a list class=addressInput    
  let existingElem = document.querySelectorAll('#marilyn .addressInput')
  for( var i=0;i<existingElem.length; i++ ) {
 
      //some elements have HTML instead of input value attrib
      if( existingElem[i].tagName == 'DIV'  ) existingElem[i].value = existingElem[i].innerHTML;
      //rm commas in addresses, nb relace with whitespace in case of 19,High St,Toytown, without spaces
      var mx = [ existingElem[i].dataset.id, existingElem[i].dataset.label, existingElem[i].value.replace(/,/g, " ").replace(/\s\s/g, " ") ];
      serverData.oldData.push( mx )
      if(debugging==2) console.log("adding this to old data []", mx );
    
  }
  //add new data
  let newElem = document.querySelectorAll('#deidre .addressInput')
  for( var i=0;i<newElem.length; i++ ) {

      //some elements have HTML  instead of input value attrib FIXME which ones? text areas?
      if( newElem[i].tagName == 'DIV' ) {
        newElem[i].value = newElem[i].innerHTML;
      }
      //strip commas from address
      if( newElem[i].dataset.label == "Address" ) {
        newElem[i].value = newElem[i].value.replace(/,/g, " ").replace(/\s\s/g, " ").trim();
      }
      //push label and value to an array
      var mx = [ newElem[i].dataset.label, newElem[i].value ];
      serverData.newData.push(mx);
      if(debugging==2) console.log("adding this to new data []", mx );

  }
  if(debugging == 2 ) console.log("sending this data ", serverData );

  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    closeModal();
    updateItem( serverData );
    showSnackBar("Contact updated", 3 );
  } 
  else {
    closeModal();
    showSnackBar("error, not updated", 3 )
    console.debug( json.errors )
  } 
  
}
async function deletePerson() {
  if( !prompt( "Are ye shure ye want to delete this fine person?") )  return;

  var serverData = new Object();
  serverData.command = "delete-person";
  serverData.relationshipID = personObj.relationshipID;
  serverData.personID = personObj.personID;
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    //need to delete from the ui
    closeModal();
    showSnackBar("you have deleted it forever", 3 );
    deleteItem( personObj );
  } 
  else {
    console.log('some kind of error ', json.errors )
    showSnackBar("error deleting", 3 )
  }
}
async function binPerson() {
  if( !prompt( "Are ye shure ye want to bn this fine person?") )  return;

  var serverData = new Object();
  serverData.command = "bin-person";
  serverData.relationshipID = personObj.relationshipID;
  serverData.personID = personObj.personID;
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    //need to delete from the ui
    closeModal();
    showSnackBar("you have binned this contact", 3 );
    deleteItem( personObj );
  } 
  else {
    console.log('some kind of error ', json.errors )
    showSnackBar("error binning", 3 )
  }
}
async function deleteDataItem( elem ) {

  if(debugging==2) console.debug('you want to delete some contact data, you are a handsome boy');

  var serverData = new Object();
  serverData.command = "delete-data";
  //serverData.personID = personObj.personID;
  serverData.relationshipID = personObj.relationshipID;
  var dataID = elem.parentNode.querySelector('input').dataset.id;
  serverData.dataID = dataID;
  const json = await sendFormData( epUrl, serverData );
  if( json.errors == 'none' ) {
    showSnackBar("data deleted", 3 );
    //rm the html
    elem.parentNode.remove();
  } else {
    //we have json.errors to show
    console.error('some kind of error ', json.errors );
    showSnackBar( json.errors, 3 );
  }

}
//event listener is in the elem, (onclick=)
function getDirections( address ){
   showSnackBar(`getting directions to ${address}`, 4);
}
//make a pc call
//nb mobile call uses href="tel" schema
//event listener is in the elem (onclick=callNow( number ) )
function callNow(number){
  showSnackBar(`calling this number ${number}`, 4);
}
function sendLetter() {
  showSnackBar("sending a letter coming soon", 4);
}
function showMap() {
  showSnackBar("map coming soon",4);
}
function sendEmail() {
  showSnackBar("send email coming soon",4);
}


//MODALS
function writeModalHTML(data) {

  //start var address data
  addressInputs ='';

  //write key value pairs as they are presented
  for( var i=0; i< data.length; i++ ) {
    
    if( data[i].addressLabel.match(/email/i) ) {
      addressInputs += `
      <div>
        <legend>${data[i].addressLabel}</legend>
        <input value="${data[i].addressValue}" data-id="${data[i].dataID}" data-label="${data[i].addressLabel}" type="email" class="bb-input addressInput" />
        <span class="bb-btn  colour7 textcolour5 addressDelBtn" >Delete</span>
        <span id="send-email" class="bb-btn  colour2 textcolour5" onclick="sendEmail(${data[i].addressValue})" >Send email</span>
      </div>`;
    }
    else if( data[i].addressLabel.match(/address/i) ) {
      //extract postcode TODO   use regex see tabs.js with browser addon
      addressInputs += `
      <div>
        <legend>${data[i].addressLabel}</legend>
        <input value="${data[i].addressValue}" data-id="${data[i].dataID}" data-label="${data[i].addressLabel}" class="bb-input addressInput" />
        <span class="bb-btn  colour7 textcolour5 addressDelBtn" >Delete</span>
        <span id="send-letter" class="bb-btn  colour2 textcolour5" >Send letter</span>
        <span id="show-map" class="bb-btn  colour2 textcolour5" onclick="showMap(${data[i].addressValue})">Show map</span>
        <span id="get-directions" class="bb-btn  colour2 textcolour5" onclick="getDirections(${data[i].addressValue})" >Get directions</span>
      </div>`;

    }
    else if( data[i].addressLabel.match(/phone|mobile/i) ) {
 		//telephone
      addressInputs += `
      <div>
        <legend>${data[i].addressLabel}</legend> 
        <input type="tel" value="${data[i].addressValue}" data-id="${data[i].dataID}" data-label="${data[i].addressLabel}" class="bb-input addressInput" />
        <span class="bb-btn colour7 textcolour5 addressDelBtn" >Delete</span>
        <span class="bb-btn colour2 textcolour5" onclick="callNow(${data[i].addressValue})" >PC call</span>
        <a class="bb-btn colour4 textcolour5" href="tel:${data[i].addressValue}" >Mobile call</a>
      </div>`
    }
    else if( data[i].addressLabel.match(/comments/i) ) {
      
      addressInputs += `
      <div>
      <legend>${data[i].addressLabel}</legend>
      <div contenteditable style="border:1px solid black;padding:10px" class="addressInput commentsInput" data-id="${data[i].dataID}" data-label="${data[i].addressLabel}" >${data[i].addressValue}</div>
      <span class="bb-btn  colour7 textcolour5 addressDelBtn" >Delete</span>
      </div>`
    }
    else if( data[i].addressLabel.match(/birthday/i) ) {
      addressInputs += `
      <div>
        <legend>${data[i].addressLabel}</legend>
        <input type="date" value="${data[i].addressValue}" data-id="${data[i].dataID}" data-label="${data[i].addressLabel}" class="addressInput" />
        <span class="bb-btn  colour7 textcolour5 addressDelBtn" >Delete</span>
      </div>`
    }
    else if( data[i].addressLabel.match(/social media/i) || data[i].addressLabel.match(/website/i) ) {
      addressInputs += `
      <div>
        <legend>${data[i].addressLabel}</legend>
        <input type="url" value="${data[i].addressValue}" data-id="${data[i].dataID}" data-label="${data[i].addressLabel}" class="bb-input addressInput" />
        <a href="https://${data[i].addressValue}" target="_blank" >
          <button class="bb-btn  colour4 textcolour5" >Go to site</button>
        </a>
        <span class="bb-btn  colour7 textcolour5 addressDelBtn" >Delete</span>
      </div>`
    }
    else {
      //default handling
      addressInputs += `
      <div>
        <legend>${data[i].addressLabel}</legend>
        <input value="${data[i].addressValue}" data-id="${data[i].dataID}" data-label="${data[i].addressLabel}" type="text" class="bb-input addressInput" />
        <span class="bb-btn  colour7 textcolour5 addressDelBtn" >Delete</span>
      </div>`

    }
	
  }
 
  return `
    <div class="bb-modal-container test" >
      <div class="bb-modal-content">
      <span class="closeModalBtn">&times;</span>
      <!-- buttons -->
      <div style="margin-top:90px" >
        <button id="update" style="margin-top:" class="bb-btn  colour1 textcolour5" >Change</button>
        <button id="bin" class="bb-btn  colour3 textcolour5"  >Bin</button>
        <button id="delete" class="bb-btn  colour7 textcolour5" >Delete</button>
        <button id="add-data" class="bb-btn  colour4 textcolour5" >Add data</button>
      </div>
      <legend>Name</legend>
      <input id="person-name" type="text" value="${personObj.personName}" class="bb-input" />

      <legend>Relationship</legend>
      <select id="modal-relationships-select" class="bb-select" ></select>
      <!-- nb sharing and permissions are handled in the relationship group -->
      <p>sharing and permissions are handled in the relationship group</p>

      <!-- container to hold existing data -->
      <div id="marilyn" >
      ${addressInputs}
      </div>

      <!-- container to hold new data -->
      <div id="deidre" ></div>

      </div>    
    </div>`

}
function createModal(modalHTML, personObj ) {

  //write modal to container
  document.querySelector('#modal-container').innerHTML = modalHTML;

  //add relationships
  for( var i=0; i<relationshipsData.length; i++ ) {
    var container = document.querySelector('#modal-relationships-select');
    writeRelOptions( relationshipsData[i], container );
  }
  document.querySelector('#modal-relationships-select').value = personObj.relationshipID;

  //add some listeners 
   //add event listener to close modal, closeModal() is in hs.js
  document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
  document.querySelector('#update').addEventListener('click', updatePerson );
  document.querySelector('#delete').addEventListener('click', deletePerson );
  document.querySelector('#add-data').addEventListener('click', addAddressDataElems );
  document.addEventListener('keydown', closeModalWithEsc ); //hs.js
  //nb other click handlers are inline HTML onclick="doSomething(data)" 

}
function createDetailedItem( personObj, data ) {
  console.info(data)
  var detail;
  //if email
  if( data[0].match(/email/i) ) {
    detail = `Email: <a href=/apps/email/add.php?email=${data[1]} >${data[1]}</a>`
  }
  //if mobile / tel
  if( data[0].match(/telephone/i) || data[0].match(/mobile/i) ) {
    detail = `
    Call on PC/laptop: <a href="/apps/voip/voip.php?number=${data[1]}" >${data[1]}</a>
    <br>
    Call on mobile: <a href="tel:${data[1]}">${data[1]}</a>`
  }
  // address
  if( data[0].match(/address/i) ) {
    //FIXME need map api here and directions api
    detail = `
    Address: ${data[1]} <br>
    Map: <a href="https://openmap.com" >${data[1]}</a> <br>
    Directions: <a href="https://aa.com" >Go</a>`
  }

  return `
  <span     
    data-person-id=${personObj.personID}
    data-person-name="${personObj.personName}" 
    data-relationship-id=${personObj.relationshipID}  
    data-relationship-name="${personObj.relationshipName}"
  >
  ${personObj.personName} (${personObj.relationshipName}) <br> ${detail}
  </span>    
  <button class="open-modal-btn" >...</button>`;

};


function createPeopleItem(data) {
  //get the container
  var container = document.querySelector('#items-container');
  var span = document.createElement('span');
  span.dataset.personId = data.personID;
  span.dataset.personName = data.personName;
  span.dataset.relationshipId = data.relationshipID;
  span.dataset.relationshipName = data.relationshipName;
  span.textContent = `${data.personName} (${data.relationshipName})`;
  container.appendChild(span);
  var button = document.createElement('button');
  //nb the class is styled in hs.css
  button.classList.add("openModalBtn");
  button.textContent = "...";
  container.appendChild(button);

}
function updateItem( data ) {
  //find the relevant span
  let spans = document.querySelectorAll('#items-container span')
  for( var i=0; i<spans.length; i++ ) {
    if( spans[i].getAttribute('data-person-id') == data.personID ) {
      //update span
      spans[i].dataset.personId = data.personID;
      spans[i].dataset.personName = data.personName;
      spans[i].dataset.relationshipId = data.relationshipID;
      spans[i].dataset.relationshipName =  data.relationshipName;
      spans[i].innerText = `${data.personName} (${data.relationshipName})`;
      break;
    }
  }
}
function deleteItem( personObj ) {
  //find the relevant span
  let spans = document.querySelectorAll('span')
  for( var i=0; i<spans.length; i++ ){
    if( spans[i].getAttribute('data-person-id') == personObj.personID ) {
	//delete the button which follows first, otherwise we lose our place in the tree
	spans[i].nextElementSibling.remove()
	spans[i].remove()
	break;
    }
  }
}
function reportEmptyList() {
  var container = document.querySelector('#items-container');
  container.innerHTML = `
  <div>
  Nothing to show
  </div>`
}