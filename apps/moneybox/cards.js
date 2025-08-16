/*
cards.js 
*/
var cardObj = {}; //TO HOLD indiv card data when req

window.addEventListener('DOMContentLoaded', async () => {
    console.info("running initDevice()");
    await initDevice(); // hs.js
    //serverObj created above
    if( serverObj.timeRemaining > 0 ) {
      //do some basic setup for UI
      console.info("you are signed in, running initApp()");
      await initApp();
    } 
    else {
      showSnackBar("You are signed out",3);
      console.info("you are signed out");
      displaySignedOut(); // in hs.js
    }
});
document.addEventListener('click', async (e) =>{
    //copy card number
    if(e.target.id=="copy") {
        var cardNumberToCopy = document.querySelector('#cardNumber1').value+document.querySelector('#cardNumber2').value+document.querySelector('#cardNumber3').value+document.querySelector('#cardNumber4').value

        //##################################a bizarre workaround to get variable into clipboard
        var dummy = document.createElement('input');
        document.body.appendChild(dummy);
        dummy.value = cardNumberToCopy;
        dummy.select();
        dummy.setSelectionRange(0, 99999); /* For mobile devices */
        //document.execCommand("copy");
        /* Copy the text inside the text field */
        navigator.clipboard.writeText(dummy.value);
        document.body.removeChild(dummy);
        console.debug("card number copied ", cardNumberToCopy);
        e.target.textContent = "copied!"
        e.target.style.background = "red"
        //closes the modal quickly for some reason without a second click

    }
    //open modal to add a new card
    if(e.target.id == "open-add-modal") {
        console.log("add a card");
        const banks = await getBankAccounts();
        writeAddModal(banks);
    }
    //add new card data
    if(e.target.id=="add-card-btn" ){
        const yes = confirm('Do you want to add this card?');
        if ( yes ) {
            console.info("adding new card");
            //colect data from UI
            var obj = new Object();
            obj.command = "add-debit-card";
            obj.bankAccountID = document.querySelector('#bankAccount-select').value;
            obj.nameOnCard = document.querySelector('#name-on-card').value;
            obj.cardType = document.querySelector('#type-select').value;
            obj.cardNumber =document.querySelector('#cardNumber1').value+document.querySelector('#cardNumber2').value+document.querySelector('#cardNumber3').value+document.querySelector('#cardNumber4').value
            obj.expiryMonth =document.querySelector('#month-select').value;
            obj.expiryYear =document.querySelector('#year-select').value;
            obj.cvc =document.querySelector('#cvc').value;
            obj.pin =document.querySelector('#pin').value;
            console.log("sending this data ", obj )
            //send data
            const json = await sendFormData( homebooksEP, obj );
            console.debug("reply from server ", json);
            //handle reply
            if( json.errors == "none" ) {
                //write the new card to list
                var data = new Object();
                data.personName = document.querySelector('#bankAccount-select').options[document.querySelector('#bankAccount-select').options.selectedIndex].text
                data.cardID = json.cardID;
                data.cardType = obj.cardType;
                writeCardRows( data );
                //clear the modal
                document.querySelector('#add-modal').innerHTML = '';
                //show message
                showSnackBar( "New card added", 3 );
            } else {
                showSnackBar("Some kind of error, see console")
                console.log(json);
            }
        } else {
            showSnackBar("New card was not added", 3)
        }
        //clear modal
        document.querySelector('#add-modal').innerHTML = "";
    }
    if( e.target.id == "close-add-modal") {
        console.info("closing add modal");
        document.querySelector('#add-modal').innerHTML = "";
    }
    //the edit modal for existing card (needs to be className because there are 1+ buttons)
    if(e.target.className == "showModalBtn") {
        console.log("opening modal");
        //get password
        var pass = prompt("What is your Brainbox password?","");
        //fetch some data
        var obj = new Object();
        obj.cardID = e.target.dataset.id;
        obj.command ="get-debit-card-by-id";
        obj.pass = pass;
        console.log("sending data", obj)
        const json = await sendFormData( homebooksEP, obj );
        console.log( json )
        if( json.errors =="none" ) {
            //save card id in case of update or del
            cardObj.cardID = json.data.cardID;
            //write modal
            writeCardModal( json.data ); // only 1 row
            //set value for card type
            document.querySelector('#type-select').value = json.data.cardType
        } else {
            console.log( "some kind of error ", json )
        }
    }
    if( e.target.id == "close-edit-modal") {
        console.info("closing card modal")
        document.querySelector('#edit-modal').innerHTML = "";
    }
    //delete card
    if(e.target.id=="delete-card"){
        const yes = confirm('Do you want to delete this card?');
        if ( yes ) {
            console.info("deleting card");
            //send data
            var obj = new Object();
            obj.command = "delete-debit-card";
            obj.cardID = cardObj.cardID;
            console.log("sending this data ", obj )
            //send data
            const json = await sendFormData( homebooksEP, obj );
            console.debug("reply from server ", json);
            //handle reply
            if( json.errors == "none" ) {
                showSnackBar( "Card deleted", 3 );
                //del card from the displayed list
                deleteCardRow();
                //close the modal
                document.querySelector('#edit-modal').innerHTML ="";
                
            } else {
                showSnackBar("Some kind of error, see console")
                console.log(json);
            }
        }
    }
    if ( e.target.id == 'update-card') {
        console.info("adding new card");
        //colect data from UI
        var obj = new Object();
        obj.command = "update-debit-card";
        obj.cardID = cardObj.cardID;
        obj.nameOnCard = document.querySelector('#name-on-card').value;
        obj.cardType = document.querySelector('#type-select').value;
        obj.cardNumber =document.querySelector('#cardNumber1').value+document.querySelector('#cardNumber2').value+document.querySelector('#cardNumber3').value+document.querySelector('#cardNumber4').value
        obj.expiryMonth =document.querySelector('#month-select').value;
        obj.expiryYear =document.querySelector('#year-select').value;
        obj.cvc =document.querySelector('#cvc').value;
        obj.pin =document.querySelector('#pin').value;
        console.log("sending this data ", obj )
        //send data
        const json = await sendFormData( homebooksEP, obj );
        console.debug("reply from server ", json);
        //handle reply
        if( json.errors == "none" ) {
            showSnackBar( "Card updated", 3 );
            console.log("card updated");
        } else {
            showSnackBar("Some kind of error, see console")
            console.log(json);
        }
    }
});
async function initApp() {

    createCSSlinks( cssUrl )
    console.log('added css link')
  	//set the tab title
    document.title = "Cards";

    //fetch cards data
    var obj = new Object();
    obj.command = "get-debit-cards";
    const json = await sendFormData( homebooksEP, obj );
    if( json.errors == 'none' ) {
        //write data to html
        console.log("got some data", json.data );
        json.data.forEach( writeCardRows );

    }
    console.log('cards.js loaded')
    
}
function writeCardRows( data ) {
    //takes personName,cardType,cardID
    var fragment = document.createElement('div');
    fragment.classList.add('cards-row');
    document.querySelector('#main').appendChild(fragment);
    var divA = document.createElement('div');
    divA.textContent = data.accountName;
    var divB = document.createElement('div');
    divB.textContent = data.cardType;
    var button = document.createElement('button');
    button.classList.add('showModalBtn');
    button.dataset.id = data.cardID;
    button.textContent = "Show";
    fragment.appendChild(divA);
    fragment.appendChild(divB);
    fragment.appendChild(button);
}
function deleteCardRow() {
    //get rows 
    var rows = document.querySelectorAll('.cards-row');
    for( var i=0; i<rows.length; i++ ) {
        if( rows[i].querySelector('button').dataset.id == cardObj.cardID ) {
             rows[i].remove();
        }
    }
}

function writeCardModal( data ) {
    //split the card number
    var cardNumber1 = data.cardNumber.substr(0,4);
    var cardNumber2 = data.cardNumber.substr(4,4);
    var cardNumber3 = data.cardNumber.substr(8,4);
    var cardNumber4 = data.cardNumber.substr(12,4);
    var html = `
    <div id="edit-modal" class="bb-modal-container test" >
    <div class="bb-modal-content">
        <div>
            <button  id="update-card" class="bb-btn colour4 textcolour5">Change</button>
            <button id="delete-card"  class="bb-btn colour7 textcolour5">Delete</button>
            <span id="close-edit-modal" class="closeModalBtn">&times;</span>
        </div>

        <img src=/images/visa.jpg>
        <img src=/images/mastercard.jpg>
        <img src=/images/amex.jpg>

 
        <legend>Card provider</legend>
        <input  type="text" id="provider" class="bb-input" value="${data.provider}" maxlength=100/>

        <legend>Card type</legend>
        <select id="type-select" class="bb-select" ></select >

        <legend>Name on the card</legend>
        <input type="text" class="bb-input" id="name-on-card" value="${data.nameOnCard}" />

        <legend>Card number (decrypted)</legend>
        <input class="creditCard4Digits" type="text" id="cardNumber1" value="${cardNumber1}" maxlength="4"  autocomplete="off" />
        <input class="creditCard4Digits" type="text" id="cardNumber2" value="${cardNumber2}" maxlength="4"  autocomplete="off" />
        <input class="creditCard4Digits" type="text" id="cardNumber3" value="${cardNumber3}" maxlength="4"  autocomplete="off" />
        <input class="creditCard4Digits" type="text" id="cardNumber4" value="${cardNumber4}" maxlength="4"  autocomplete="off" />
        <button class="bb-btn colour4 textcolour5" id="copy" >Copy</button>
        
        <legend>Expiry date</legend>
        <select id="month-select" ></select>

        <select id="year-select" ></select>

        <legend>CVC number (decrypted)</legend>			
        <input  type="text" id="cvc" value="${data.cvc}" maxlength=3  autocomplete="off"/> 
        <div ><a href="https://www.cybertec.net/cvv.html"  target=blank>What is this?</a></div>

        <legend>PIN (decrypted)</legend>
        <input  type="text" id="pin" value="${data.pin}" maxlength=4  autocomplete=off/>
    </div>`;
    //render the modal html
    document.querySelector('#edit-modal').innerHTML = html;
    //select the corr option in select lists
    renderMonthsOptions( document.querySelector('#month-select') );
    document.querySelector('#month-select').value = data.expiryMonth;
    renderYearsOptions( document.querySelector('#year-select'), 7 ); //container, num of years to write
    document.querySelector('#year-select').value = data.expiryYear;
    renderCardProvidersOptions( document.querySelector('#type-select') );
    document.querySelector('#type-select').value = data.cardType;
}
function writeAddModal(banks) {

    var html = 
    `<div  class="bb-modal-container test" >
        <div class="bb-modal-content">
        <div>
            <button id="add-card-btn" class="bb-btn colour4 textcolour5">Add</button>
            <span id="close-add-modal" class="closeModalBtn">&times;</span>
        </div>
    
        <img src=/images/visa.jpg>
        <img src=/images/mastercard.jpg>
        <img src=/images/amex.jpg>

        <legend>Bank account for this card</legend>
        <select id="bankAccount-select" class="bb-select" >
            <option value=0 selected>Choose</option>
        </select>

        <legend>Name on the card</legend>
        <input type="text" id="name-on-card" class="bb-input" />

        <legend>Card type</legend>
        <select id="type-select" class="bb-select" ></select >

        <legend>Card number</legend>
        <input type="text" id="cardNumber1" value="" maxlength="4" autocomplete=off>
        <input type="text" id="cardNumber2" value="" maxlength="4" autocomplete=off>
        <input type="text" id="cardNumber3" value="" maxlength="4" autocomplete=off>
        <input type="text" id="cardNumber4" value="" maxlength="4" autocomplete=off>
    
        <legend>Expiry date</legend>
        <select id="month-select" ></select>
        <select id="year-select" ></select>

        <legend>Security number (CVV)</legend>				
        <input  type="text" id="cvc" value=""  placeholder="3 digit number on the back"  maxlength=3  autocomplete=off/> 
        <div><a href="https://www.cvvnumber.com/" target=blank>What is this?</a></div>

        <legend>PIN number</legend>
        <input  type="text" id="pin" value="" placeholder="PIN" maxlength=4  autocomplete=off/>

        </div>			
    </div>`;
    //write to div output
    console.info("trying to show modal")
    document.querySelector('#add-modal').innerHTML = html;

    //write month and year select lists
    renderMonthsOptions( document.querySelector('#month-select') );
    renderYearsOptions( document.querySelector('#year-select'), 7 ); //container, num of years to write
    renderCardProvidersOptions( document.querySelector('#type-select') );
    //write the banks
    console.log("trying to write bank select list, data recd is ", banks );
    renderBankAccOptions( document.querySelector('#bankAccount-select'), banks );

}
