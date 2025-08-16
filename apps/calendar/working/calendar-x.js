
//paths
const ep = "ep.php";
const cssUrl = "calendar.css";

//modal
var modalContainer = document.querySelector('#modal-container')


//buttons
var addBtn = document.querySelector('#add-btn')
var editBtn = document.querySelector('#edit-btn')
var deleteEventBtn = document.querySelector('#delete-event-btn')
var deleteAllBtn = document.querySelector('#delete-all-btn')

var showPersonBtn = document.querySelector('#show-person-btn')

var outer = document.querySelector('.outer')
var sliderX = document.querySelector('.sliderX')


//dates and times
var t1 = document.querySelector('#t1')	
var d1 = document.querySelector('#d1')
var t2 = document.querySelector('#t2')
var d2 = document.querySelector('#d2')

//rpt events
var freqSelectList = document.querySelector('#freq-select-list')
var intervalDiv = document.querySelector('#interval-div')
var gridOfOneWeek =document.querySelector('#gridOfOneWeek') 
var monthlySelectList = document.querySelector('#monthly-select-list')
var gridOfMonthdays = document.querySelector('#gridOfMonthdays')
var gridOfWeeks = document.querySelector('#gridOfWeeks')
var yearlySelectList = document.querySelector('#yearly-select-list')
var gridOfMonths = document.querySelector('#gridOfMonths')
var gridOfMonthdaysForYear = document.querySelector('#gridOfMonthdays-year')
var gridOfWeeksForYear = document.querySelector('#gridOfWeeks-year')

var itEnds = document.querySelector('#itEndsDiv')
var endSelectList = document.querySelector('#end-select-list')
var countDiv = document.querySelector('#count-div')
var untilDiv = document.querySelector('#until-div')

//count and until input elements
var endCount = document.querySelector('#end-count')
var endUntil = document.querySelector('#end-until')


var DoM
var DoW
var WoY
var MoY
var WoM
var selectedDate


//init on load
window.addEventListener('load', e => {
	createCSSlinks( cssUrl )

	//form
	if( document.forms['eric'] ) { 
		var ericForm = document.forms['eric']  //name=eric  id=calendarEdit
		//declare some inputs which are created programattically
		var eventID = document.createElement("input")
		eventID.setAttribute("type", "hidden")
		eventID.setAttribute("name", "id")
		ericForm.appendChild(eventID)

		var eventAction = document.createElement("input")
		eventAction.setAttribute("type", "hidden")
		eventAction.setAttribute("name", "doWhat")
		ericForm.appendChild(eventAction)

		var eventByday = document.createElement("input")
		eventByday.setAttribute("type", "hidden")
		eventByday.setAttribute("name", "byday")
		ericForm.appendChild(eventByday)
		var eventBymonthday = document.createElement("input")
		eventBymonthday.setAttribute("type", "hidden")
		eventBymonthday.setAttribute("name", "bymonthday")
		ericForm.appendChild(eventBymonthday)

		var eventBymonth = document.createElement("input")
		eventBymonth.setAttribute("type", "hidden")
		eventBymonth.setAttribute("name", "bymonth")
		ericForm.appendChild(eventBymonth)

		var exDate = document.createElement("input")
		exDate.setAttribute("type", "hidden")
		exDate.setAttribute("name", "exDate")
		ericForm.appendChild(exDate)
	}

});
//listen for all click events
document.addEventListener('click', elem => {

	elem.preventDefault
	/*
		//OPEN NEW EVENT
	*/
	if(elem.target.classList.contains('weekday')||elem.target.classList.contains('weekend')||elem.target.classList.contains('hour-container')) {

		//clear the form, some manually see function
		resetForm() //ln 551
		//reset hidden repeat divs
		resetModalDisplay()
		ericForm['doWhat'].value = "insert"
		//get the week num from the earlier sibling elem with class=weekNum
		elem.target.getAttribute('data-wk') // this is too fiddly to extract from weekNum div higher up the col, it is buried in <a>week 45</a> in a cousin!
		d1.value = elem.target.getAttribute('data-date')
		d2.value = elem.target.getAttribute('data-date')
		dateObj = new Date( d1.value )		
		//preselect DoM MoY and WoM etc don't wait for user to click, just do it here, there is no js week no function, it's already in the html so use it
		prepareGrids(dateObj)

		//rest modal buttons
		addBtn.style.display = 'inline-block'
		editBtn.style.display = 'none'
		deleteEventBtn.style.display = "none"
		deleteAllBtn.style.display = "none"
		showPersonBtn.style.display = 'none'

		//show the modal
		modalContainer.style.display = 'block'
	}

	/*
		//OPEN AN EXISTING EVENT
	*/
	if( elem.target.classList.contains('event') ) {

		//clear the form, some manually see function
		resetForm() //ln 551
		//reset hidden repeat divs
		resetModalDisplay()

		ericForm['doWhat'].value = "update"

		//get event data from server
		getEventData( elem.target.getAttribute('data-id') )
		//nb clicking a repeating event does not collect the actual event clicked, the db only has the starting event date
		//so we need to get the data-date attrib from the parent div into a global var, it may also be needed for deleting one of repeating occur ln 181
		selectedDate = elem.target.parentNode.getAttribute('data-date')

		//rest modal buttons
		addBtn.style.display = 'none'
		editBtn.style.display = 'inline-block'
		deleteEventBtn.style.display = 'inline-block'
		deleteAllBtn.style.display = 'inline-block'

		//show the modal
		modalContainer.style.display = 'block'
	}

	/*
		//INSERT A NEW EVENT
	*/
	if(elem.target.id == 'add-btn') {

		//get user selected div from grids add to ericForm[byday] etc
		getDataFromGrids() //ln418

		//submit the form, will auto close the modal and get new html from server
		ericForm.submit()

	}

	/*
		//UPDATE EXISTING EVENT
	*/
	if(elem.target.id == 'edit-btn') {

		//get user selected div from grids add to ericForm[byday] etc
		getDataFromGrids() //ln418

		//submit the form, will auto close the modal and get new html from server
		ericForm.submit()
	}


	/*
		//DELETE EXISTING EVENT OR ONE OCCURANCE OF REPEATING EVENT
	*/
	if(elem.target.id == 'delete-event-btn') {

		if( ericForm['freq'].value == 'NONE' ) {
			//we are deleting a non-recurring event
			ericForm['doWhat'].value = "delete"
		} 
		else {
			//change the value of doWhat var, it is hardcoded html
			ericForm['doWhat'].value = "exDate"
			ericForm['exDate'].value = selectedDate 
		}

		//submit the form, will auto close the modal and get new html from server
		ericForm.submit()
	}

	/*
		//DELETE ALL OCCUR OF RPEATING EXISTING EVENT
	*/
	if(elem.target.id == 'delete-all-btn') {
		//change the value of doWhat var, it is hardcoded html
		ericForm['doWhat'].value = "delete"

		//submit the form, will auto close the modal and get new html from server
		ericForm.submit()
		
	}

	//user clicks a day label ie Mon 6
	if( elem.target.classList.contains('day-label') ) {
		console.log('you want to open a day')
	}

	if( elem.target.classList.contains('outer') ) {

		if( sliderX.classList.contains('selected') ){
			sliderX.classList.remove('selected')
			
			t1.style.display='inline-block'
			t2.style.display='inline-block'
		} else {
			sliderX.classList.add('selected')
			
			t1.style.display='none'
			t1.value = "00:00"
			t2.style.display='none'
			t2.value = "00:00"
		}
	}

	//toggle weekdays in gridOfOneWeek
	if( elem.target.classList.contains('rr') )  {
		if(elem.target.classList.contains('selected')) {
			elem.target.classList.remove('selected')
		} else {
			elem.target.classList.add('selected')
		}
	}
	//toggle weekdays in gridOfMonthdays
	if( elem.target.classList.contains('dd') )  {
		if(elem.target.classList.contains('selected')) {
			elem.target.classList.remove('selected')
		} else {
			elem.target.classList.add('selected')
		}
	}
	//toggle weekdays in gridOfWeeks
	if( elem.target.classList.contains('tq') )  {
		if(elem.target.classList.contains('selected')) {
			elem.target.classList.remove('selected')
		} else {
			elem.target.classList.add('selected')
		}
	}

	//toggle weekdays in gridOfMonths
	if( elem.target.classList.contains('gg') )  {
		if(elem.target.classList.contains('selected')) {
			elem.target.classList.remove('selected')
		} else {
			elem.target.classList.add('selected')
		}
	}

	//CLOSE modal
	if(elem.target.classList.contains('closeModalBtn') ) {
		modalContainer.style.display = 'none';
	}

	//click to show or hide a particular calendar in calendars-modal
	if(elem.target.classList.contains('selectCalendar') ) {

		//toggle the elem showing whether the cal is selected or not
		var calName = elem.target.getAttribute('data-calendar')

		if( elem.target.classList.contains('selected') ) {
			//remove selected from class list
			elem.target.innerHTML = '&#10799;'
			elem.target.classList.remove('selected')
			localStorage.setItem(calName+'-selected', false)
			console.log('turning off calendar '+calName )
		} else {
			//add selected to class list
			elem.target.classList.add('selected')
			elem.target.innerHTML = '&#x2714;'
			localStorage.setItem(calName+'-selected', true)
			console.log('turning on calendar '+calName )
		}
		//TOGGLE EVENTS PER CALENDAR CHOICE TODO
		toggleEventDisplay( calName )

	}

	//click to add a new calendar name
	if(elem.target.id == 'add-new-calendar-btn' ) {
		let newCalForm = document.createElement('form')
		newCalForm.method = 'POST'
		newCalForm.action = '/displayCalendar.php'


		let a = document.createElement("input")
		a.name="doWhat"
		a.value='addCalendar'
		newCalForm.appendChild(a)

		let b  = document.createElement("input")
		b.name = 'newCalendar'
		b.value = document.querySelector('#newCalendarName').value
		newCalForm.appendChild(b)  

		document.body.appendChild(newCalForm)
		newCalForm.submit()
	}

})

//save users choice of calendar colour (in calendar modal) to localStorage 
function saveCalendarColour( calendar, colourValue ) {
	if (typeof(Storage) !== "undefined") {
		// add underscores for whitespaces
		//let modCal = calendar.replace(" ","_")
		localStorage.setItem( calendar, colourValue )
		//prove the colour was saved
		console.log('local storage with this name '+calendar+' has this value ' + localStorage.getItem( calendar ))
	} else {
	    console.log( "Sorry! Elizabeth.Elizabeth. No Web Storage support.." )
	}
}

//add some colour to different calendars
function colourEvents() {

	//collect all events in the window
	let calendars = document.querySelectorAll('.event')
	//report how many events we have
	console.log('found this many events to colour '+calendars.length)
	for( var i=0; i<calendars.length; i++ ) {

		//get the calendar name for this event
		let cal = calendars[i].getAttribute('data-calendar')
		//set the background to the calendar colour
		calendars[i].style.background = localStorage.getItem(cal)
	}	
}
//run on load
colourEvents();

//set the colours in the modal listing calendars from localStorage
//the modal has a type=color input using HTML5 the value needs to be set to any in localStorage, or some default colour
function colourCalendarsInModal() {

	let defaultColour = "#BA3FAA"  //violet  //TODO put this globally ??

	//collect the cal names from the HTML
	let calendars = document.querySelectorAll('.selectColour')
	for( var i=0; i<calendars.length; i++ ) {
		//get the calendar name for this event 
		let cal = calendars[i].getAttribute( 'data-calendar' )  
		if( localStorage.getItem( cal ) != '' ) {
			//set the value of the input 
			calendars[i].value = localStorage.getItem( cal )
		} else {
			//set default
			calendars[i].value = defaultColour
		}
	}	

}
//run on load
colourCalendarsInModal();

//show or hide events, depending on users saved prefs
//all calendars are selected to show by default (hardcoded in HTML) and all events default to show
function setCalendarStatusInModal() {
	//collect the cal elements from the HTML
	let calendars = document.querySelectorAll('.selectCalendar')
	for( var i=0; i<calendars.length; i++ ) {
		//get cal name
		let calName = calendars[i].getAttribute('data-calendar')

		if( localStorage.getItem( calName+'-selected') == 'false' ) {
			console.log('deselecting '+calName )
			calendars[i].classList.remove('selected')			
		}
	}
}
//on load, check calendars and show or hide accordingly
function showEventsForSelectedCalendars() {

	//collect the cal elements from the HTML
	let calendars = document.querySelectorAll('.selectCalendar')
	//call this once outside the loop
	let events = document.querySelectorAll('.event')  

	for( var i=0; i<calendars.length; i++ ) {
		//read localStorage
		let calName = calendars[i].getAttribute('data-calendar')
		if( localStorage.getItem( calName+'-selected') == 'true' ) {
			//localStorage exists and is set to true
			showEvents( events, calName )
		} else {
			//either no localStorage, or localStorage(cal name) == false

		}
	}
}


function toggleEventDisplay( calendar ) {

	//call this once outside the loop
	let events = document.querySelectorAll('.event')  

	//loop all events and check 
	for( var i=0; i<events.length; i++ ) {

		//if event is related to our action
		if( events[i].getAttribute('data-calendar') == calendar ) {

console.log('display before toggle= '+events[i].style.display)
			//found a event of the rel calendar
			if( events[i].style.display == 'none') {  //TODO is there a toggle function ? 
				//show the event
				events[i].style.display = 'inline-block'
				console.log('showing event')
			} else {
				//hide the event
				events[i].style.display = 'none'
				console.log('hiding event')				
			}
		}
	}
}

//listen for all onchange events
document.addEventListener('change', elem => {

	console.log(elem.target)

	//click to change the colour of a calendar
	if( elem.target.classList.contains('selectColour') ) {
		//get calendar name the user has selected
		
		var calendar = elem.target.getAttribute('data-calendar') 
		console.log('you want to change the colour of calendar called ... '+ calendar )
		console.log('the colour you selected was ' + elem.target.value)
		//save colour choice to localStorage
		saveCalendarColour( calendar, elem.target.value )
		//reset the event colours
		colourEvents()

	}


	//changing start date
	if( elem.target.id == 'd1') {
		d2.value = d1.value
	}

	//changing start time t1=> create t2 by adding an hr
	if( elem.target.id == 't1' ) {
		var stringHr = elem.target.value.substr(0,2)
		stringHr = Number( stringHr )
		stringHr += 1
		stringHr = stringHr.toString()
		var stringMi = elem.target.value.substr(3,5)
		//reassemble!
		t2.value = stringHr + ":" + stringMi
	}


	//user changes rpt event freq
	if(elem.target.name == 'freq') {

		//clear the display
		resetModalDisplay()
		
		if(elem.target.value == 'NONE') {
			itEnds.style.display = "none"
			intervalDiv.style.display = "none"
			resetModalDisplay()
		}
		if( elem.target.value == "DAILY") { 
			resetModalDisplay()
			intervalDiv.style.display = "inline-block"
			itEndsDiv.style.display = "block"
			document.querySelector('#interval-period-label').textContent = "days"
		}
		if( elem.target.value == "WEEKLY") { 
			resetModalDisplay()
			gridOfOneWeek.style.display = "block"
			intervalDiv.style.display = "inline-block"
			document.querySelector('#interval-period-label').textContent = "weeks"
			itEndsDiv.style.display = "block"
		}

		if( elem.target.value == "MONTHLY") {
			resetModalDisplay()
			monthlySelectList.style.display = "inline-block"
			intervalDiv.style.display = "inline-block"
			itEndsDiv.style.display = "block"
			document.querySelector('#interval-period-label').textContent = "months"
		}

		if( elem.target.value == "YEARLY") {
			resetModalDisplay()
			yearlySelectList.style.display = "inline-block"	
			intervalDiv.style.display = "inline-block"
			itEndsDiv.style.display = "block"
			document.querySelector('#interval-period-label').textContent = "years"
			//show months Jan - Dec
			gridOfMonths.style.display = "block"
		}

	}
	//select monthly rpt DoM or DoW 
	if(elem.target.id == 'monthly-select-list') {
		//clear the display
		gridOfMonthdays.style.display = "none"
		gridOfWeeks.style.display = "none"

		if( elem.target.value == "gridOfMonthdays") {
			gridOfMonthdays.style.display = "block"
		}
		if( elem.target.value == "gridOfWeeks") {  
			gridOfWeeks.style.display = "block"
		}
	}

	//select yearly 
	if(elem.target.id == 'yearly-select-list') {

		gridOfWeeksForYear.style.display = 'none'
		gridOfMonthdaysForYear.style.display = 'none'

		if( elem.target.value == "gridOfMonthdays-year") { 
			gridOfMonthdaysForYear.style.display = 'inline-block'
		}
		if( elem.target.value == "gridOfWeeks-year") { 
			gridOfWeeksForYear.style.display = 'inline-block'
		}
	}

	//rpt count checkbox, the other 2 inputs are handled in onchange below
	if(elem.target.id == "end-select-list") {

		countDiv.style.display = 'none'
		untilDiv.style.display = 'none'
		endCount.value = 0
		endUntil.value = ''

		if(elem.target.value == 'after') {
			countDiv.style.display = 'inline-block'
			endCount.value = 1
		}
		if(elem.target.value == 'date') {
			untilDiv.style.display = 'inline-block'
			endUntil.value = d1.value  //currently selected start day
		}
	}

	//rpt 'count' var, the number variation
	if( elem.target.name == "count" ) {
		//clear alternative input
	        endUntil.value = ""
	}
	//rpt 'count' var, the date variation
	if( elem.target.name == "until" ) {
		//clear alt input	
		endCount.value = 0
	}

})

//preselects DoW DoM WoM M etc in the html grids
function prepareGrids(dateObj) {

	MoY = dateObj.getMonth() + 1  //rtns 0-11
	DoM = dateObj.getDate()  // rtns 1-31
	WoM = getWeekOfTheMonth( dateObj )
	DoW = getWeekDay( dateObj ) //RN function, rtns MO - SU

	console.log("the DoM= "+DoM)
	console.log('event is the '+WoM+ ' week of the month')
	console.log("the DoW= "+DoW)
	console.log("the week number="+WoY) // this may be 5
	console.log("month of the year= "+MoY)

	//remove prev selected elem AND select the elem corresp to the selected date 
	let daysOfWeek = document.querySelectorAll('.rr')
	for(let i=0; i<daysOfWeek.length; i++ ) {
		if( daysOfWeek[i].getAttribute('data-weekday') == DoW ) {
			daysOfWeek[i].classList.add('selected')
		} else {
			daysOfWeek[i].classList.remove('selected')
		}
	}	
	let months = document.querySelectorAll('.gg')
	for(let i=0; i<months.length; i++ ) {
		if( months[i].getAttribute('data-mnth') == MoY ) {
			months[i].classList.add('selected')
		} else {
			months[i].classList.remove('selected')
		}
	}	
	let days = document.querySelectorAll('.dd')
	for(let i=0; i<days.length; i++ ) {
		if( days[i].getAttribute('data-day') == DoM ) {
			days[i].classList.add('selected')
		} else {
			days[i].classList.remove('selected')
		}
	}	
	let p = WoM+DoW  // rtns a string 1MO
	let tq = document.querySelectorAll('.tq')
	for(let i=0; i<tq.length; i++ ) {
		if( tq[i].getAttribute('data-dow') == p ) {
			tq[i].classList.add('selected')
		} else {
			tq[i].classList.remove('selected')
		}
	}
}
//get repeating data from grids into ericForm[]
function getDataFromGrids() {
	//check what the user has selected for repeating freq
	let freq = document.querySelector('#freq-select-list')
	let valString = ""
	let mnthString = ""

	switch( freq.value ) {

		case "WEEKLY":
			let rr = document.querySelectorAll('#gridOfOneWeek .rr.selected') //alt " #grid > .rr.selected " class rr AND selected 
			for( let i=0; i< rr.length; i++ ) {
				valString += rr[i].getAttribute('data-weekday') //rtns value
				valString += ","  //comma sep list
			}
			//rm last comma from the list MO,TU,WE,
			valString = valString.substr(0, valString.length-1)  //start at 0, take next n-1 char
			ericForm['byday'].value= valString

		break;

		case "MONTHLY":
			//check what the user has selected
			let msl = document.querySelector('#monthly-select-list')
			if( msl.value == 'gridOfMonthdays' ) {
				//user has selected a DoM
				let gdd = document.querySelectorAll('#gridOfMonthdays .dd.selected')  //the whole div gridOfMonthdays
				for( let i=0; i<gdd.length; i++ ) {
					valString += gdd[i].getAttribute('data-day') //rtns value
					valString += ","  //comma sep list
				}
				//rm last comma from the list MO,TU,WE,
				valString = valString.substr(0, valString.length-1)  //start at 0, take next n-1 char
				ericForm['bymonthday'].value= valString
			}
			if( msl.value == 'gridOfWeeks' ) {
				//user has selected a DoW and WoM
				let tq = document.querySelectorAll('#gridOfWeeks .tq.selected')  //the class of each data elem in gridOfWeeks
				for( let i=0; i<tq.length; i++ ) {
					valString += tq[i].getAttribute('data-dow') //rtns value 2MO etc
					valString += ","  //comma sep list
				}
				//rm last comma from the list MO,TU,WE,
				valString = valString.substr(0, valString.length-1)  //start at 0, take next n-1 char
				ericForm['byday'].value= valString
			}

		break;

		case "YEARLY":
			//get the month or months seleced in any case
			let ggg = document.querySelectorAll('#gridOfMonths .gg.selected')  
			for( let i=0; i<ggg.length; i++ ) {
				mnthString += ggg[i].getAttribute('data-mnth') 
				mnthString += ","  //comma sep list
			}
			//rm last comma from the list MO,TU,WE,
			mnthString = mnthString.substr( 0, mnthString.length-1 )  //start at 0, take next n-1 char
			ericForm['bymonth'].value= mnthString
		
			//check what the user has selected for the day of the month
			let ysl = document.querySelector('#yearly-select-list')
			if( ysl.value == 'gridOfWeeks-year' ) {
				//yearly and DoW and WoM
				let tq = document.querySelectorAll('#gridOfWeeks-year .tq.selected')
				for( let i=0; i<tq.length; i++ ) {
					valString += tq[i].getAttribute('data-dow') //rtns value 2MO etc
					valString += ","  //comma sep list
				}
				//rm last comma from the list MO,TU,WE,
				valString = valString.substr(0, valString.length-1)  //start at 0, take next n-1 char
				ericForm['byday'].value= valString

			}
			if( ysl.value == 'gridOfMonthdays-year' ) {
				//yearly and MoY and DoM
				let gdd = document.querySelectorAll('#gridOfMonthdays-year .dd.selected')
				for( let i=0; i<gdd.length; i++ ) {
					valString += gdd[i].getAttribute('data-day') //rtns value
					valString += ","  //comma sep list
				}
				//rm last comma from the list MO,TU,WE,
				valString = valString.substr(0, valString.length-1)  //start at 0, take next n-1 char
				ericForm['bymonthday'].value= valString
			}

		break;

	}
}

//rtn a week number in a month for a given DoM 
function getWeekOfTheMonth( dateObj ) {

	let dt=0, k=0, wom=0
	let d = dateObj.getDate() //1-31
	let w = dateObj.getDay() + 1  //1-7

	if( Math.floor( d % 7) > 0) { 
	    dt = Math.floor(d % 7)
	} else {
	    dt = 7
	}
	
	if(w - dt > 0) {
		k = w -dt
	} else {
		k = w -dt + 7
	}
	
	wom = Math.ceil( (d+k)/7 )

	//if WoM = 5 ie the last week of a month, convert to iCal last week of month eg -1
	if( wom == 5 ) wom = -1 

	return  wom
}

function getWeekDay( dateObj ){

    //Create an array containing each day, starting with Sunday.
    var weekdays = new Array(
        "SU", "MO", "TU", "WE", "TH", "FR", "SA"
    );
    //Use the getDay() method to get the day.
    var i = dateObj.getDay(); //rtns 0-6
    //Return the element that corresponds to that index.
    return weekdays[i];
}

function resetModalDisplay() {

	intervalDiv.style.display = "none"
//wkly
	gridOfOneWeek.style.display = "none"
//mnthly
	monthlySelectList.style.display = "none"
	gridOfMonthdays.style.display = "none"
	gridOfWeeks.style.display = "none"
//yearly
	yearlySelectList.style.display = "none"
	gridOfMonths.style.display = "none"
	gridOfMonthdaysForYear.style.display = "none"
	gridOfWeeksForYear.style.display = "none"
//ending
	itEnds.style.display = "none"
	countDiv.style.display = "none"
	untilDiv.style.display = "none"

}

function resetForm() {
	ericForm.reset()
	ericForm['id'].value = ''
	ericForm['doWhat'].value = ''
	ericForm['byday'].value = ''
	ericForm['bymonthday'].value = ''
	ericForm['bymonth'].value = ''
	ericForm['exDate'].value = ''

	console.log('resetting user form inputs to empty')
}

//get data for selected event from the server into a modal
function getEventData(eventId) {

	xhr = new XMLHttpRequest();
	xhr.onreadystatechange = function() {

		if (this.readyState == 4 && this.status == 200) {

			var eventData = JSON.parse(this.responseText);
console.log(eventData)
			if( eventData.id ) {

				//get event data
				ericForm['id'].value = eventData.id
				//doWhat is set on modal opening
				//nb setting ericForm[].value = also inserts the data so it shows to the user in html
				ericForm['d1'].value = selectedDate //eventData.startDTG.substr( 0,10 )   // "startDTG": "2020-02-29 20:00:00",
				ericForm['d2'].value = selectedDate //eventData.endDTG.substr( 0,10 )  // 2020-02-29
				ericForm['t1'].value = eventData.startDTG.substr( 11,5 )  //20:00
				ericForm['t2'].value = eventData.endDTG.substr( 11,5 )

				//if time on and time off = 00:00 it must be all day, so check the checkbox
				if( ericForm['t1'].value == '00:00' && ericForm['t2'].value == '00:00' ) {
					sliderX.classList.add('selected')
      					sliderX.textContent = 'On'
					//hide time inputs
					t1.style.display='none';
					t2.style.display='none';
				}

				//interval
				ericForm['interval'].value = eventData.interval
				if( eventData.interval = '1' ) { 
					//no rpt, default = 1
					intervalDiv.style.display = 'none'
				} else {
					intervalDiv.style.display = 'inline-block'
				}

				ericForm['freq'].value = eventData.freq
				//highlight the related elem in the grids with class=selected
				if( eventData.freq == 'WEEKLY' ) {
					gridOfOneWeek.style.display = 'block'
					let days = eventData.byday.split(",")	
					let rr = document.querySelectorAll('#gridOfOneWeek .rr')
					for( let i=0; i<days.length; i++  ) {
						for( let j=0; j<rr.length; j++ ) {
							if( rr[j].getAttribute('data-weekday') == days[i] ) {
								rr[j].classList.add('selected')
							}
						}
					}
				}

				if( eventData.freq == 'MONTHLY' ) {

					//show select list
					monthlySelectList.style.display = 'inline-block'

					//monthly rpt + bymonthday
					if( eventData.bymonthday != '' ) {
						//select the corr select value
						monthlySelectList.value = 'bymonthday'
						//show month days grid
						gridOfMonthdays.style.display = 'block'
						//extract bymonthdays if more than one and loop, setting class=selected if matched
						let mnthdays = eventData.bymonthday.split(",")
						let dd = document.querySelectorAll('#gridOfMonthdays .dd')
						for( let i=0; i<mnthdays.length; i++  ) {
							for( let j=0; j<dd.length; j++ ) {
								if( dd[j].getAttribute('data-day') == mnthdays[i] ) {
									dd[j].classList.add('selected')
								}
							}
						}
					}

					//monthly rpt + byday
					if( eventData.byday != '' ) {

						//select the corr select value
						monthlySelectList.value = 'bymonthbyday'

						//show month of weekdays grid
						gridOfWeeks.style.display = 'block'

						//extract bydays if more than one and loop, setting class=selected if matched
						let wkdays = eventData.byday.split(",") //3MO  4MO
						let tq = document.querySelectorAll('#gridOfWeeks .tq')
						for( let i=0; i<wkdays.length; i++  ) {
							for( let j=0; j<tq.length; j++ ) {
								if( tq[j].getAttribute('data-dow') == wkdays[i] ) {
									tq[j].classList.add('selected')
								}
							}
						}
					}
				}

				if( eventData.freq == 'YEARLY' ) {
					
					//show select list
					yearlySelectList.style.display = 'inline-block'

					//show gridOfMonths in any case
					gridOfMonths.style.display = 'block'
					//highlight rel elements setting class=selected
					let mnths = eventData.bymonth.split(",")
					let gg =  document.querySelectorAll('#gridOfMonths .gg')
					for( let i=0; i<mnths.length; i++  ) {
						for( let j=0; j<gg.length; j++ ) {
							if( gg[j].getAttribute('data-mnth') == mnths[i] ) {
								gg[j].classList.add('selected')
							}
						}
					}


					//YEARLY rpt + bymonthday
					if( eventData.bymonthday != '' ) {

						//choose rel val for year select list	
						yearlySelectList.value = 'gridOfMonthdays-year' 

						//show month days grid
						gridOfMonthdaysForYear.style.display = 'inline-block'
						//extract bymonthdays if more than one and loop, setting class=selected if matched
						let bymonthdays = eventData.bymonthday.split(",")
						let ddd = document.querySelectorAll('#gridOfMonthdays-year .dd')
						for( let i=0; i<bymonthdays.length; i++  ) {
							for( let j=0; j<ddd.length; j++ ) {
								if( ddd[j].getAttribute('data-day') == bymonthdays[i] ) {
									ddd[j].classList.add('selected')
								}
							}
						}
					}

					//monthly rpt + byday
					if( eventData.byday != '' ) {

						//choose rel val for year select list	
						yearlySelectList.value = 'gridOfWeeks-year'

						//show month of weekdays grid
						gridOfWeeksForYear.style.display = 'inline-block'

						//extract bydays if more than one and loop, setting class=selected if matched
						let bydays = eventData.byday.split(",") //3MO  4MO
						let tqq = document.querySelectorAll('#gridOfWeeks-year .tq')
						for( let i=0; i<bydays.length; i++  ) {
							for( let j=0; j<tqq.length; j++ ) {
								if( tqq[j].getAttribute('data-dow') == bydays[i] ) {
									tqq[j].classList.add('selected')
								}
							}
						}
					}
				}
				//if event is repeating ,show ends ... div
				if( eventData.freq != 'NONE' ) {
					//display the divs
					itEnds.style.display = 'block'
					//if until date is 'end of time' in db then set it empty in modal
					if( eventData.until == '2100-12-31' ) {
						endSelectList.value = 'never'
					}

					if( eventData.until != '2100-12-31' ) {
						//event has end date or a num of repeats
						if( eventData.count > 1 ) {
							//the event has a count
							//set the select list value
							endSelectList.value = 'after'
							//display the input
							countDiv.style.display = 'inline-block'
							//set the input value
							ericForm['count'].value = eventData.count
						} else {
							//the event has an end date
							ericForm['until'].value = eventData.until
							//set the select list value
							endSelectList.value = 'date'
							//display the input
							untilDiv.style.display = 'inline-block'
							//set the input value
							ericForm['until'].value = eventData.until

						}
					}
				}
				ericForm['groupID'].value = eventData.groupID
				
				ericForm['groupPermissions'].value = eventData.groupPermissions

				ericForm['subject'].value = eventData.subject
				ericForm['comment'].value = eventData.comment
				ericForm['action'].value = eventData.action
				//TODO need to revisit tags after GL account names ... 
				//ericForm['tag1'].value = eventData.tag1
				//ericForm['tag2'].value = eventData.tag2  

				ericForm['tag3'].value = eventData.tag3
				ericForm['calendarID'].value = eventData.calendarID
				ericForm['class'].value = eventData.class
				ericForm['status'].value = eventData.status
				//handle any named websites
				if(eventData.url != 'null') {
					//we have a website
					ericForm['url'].value = eventData.url
					document.querySelector('#websiteLinkDiv').href = eventData.url
				} else {
					ericForm['url'].value = ''
					document.querySelector('#websiteLinkDiv').href = ''
				}


				ericForm['personName'].value = eventData.personName
				if( ericForm['personName'].value != '' ) {
					//we have found a name
					showPersonBtn.style.display = 'block'
					//set url to get the person from db
					showPersonBtn.href = '/searchList.php?id='+eventData.id+'&tb=people'
				}

				ericForm['location'].value = eventData.location
				ericForm['geo'].value = eventData.geo

			} else {
				console.log('cannot get data')
			}
		}
	}

	var formData = new FormData() //dont use html form 'eric' it is full of stuff we don't want for this call
	formData.append( "id", eventId )
	var serverUrl = "/calendarGetEvent.php";
	xhr.open( "POST", serverUrl ); 
	xhr.send(formData);
}



//create a new cookie 
function setCookie(name,value,days) {
    var expires = "";
    if (days) {
        var date = new Date();
        date.setTime(date.getTime() + (days*24*60*60*1000));
        expires = "; expires=" + date.toUTCString();
    }
    document.cookie = name + "=" + (value || "")  + expires + "; path=/";
}
//get cookie
/*
function getCookie(name) {
    var nameEQ = name + "=";
    var ca = document.cookie.split(';');
    for(var i=0;i < ca.length;i++) {
        var c = ca[i];
        while (c.charAt(0)==' ') c = c.substring(1,c.length);
        if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length,c.length);
    }

    return null;
}
*/
//delete cookie
function eraseCookie(name) {   
    document.cookie = name+'=; Max-Age=-99999999;';  
}

console.log('calendar.js is loaded')


