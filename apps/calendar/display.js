/*
    calendar.js for displayCalendar.php
*/
//paths
var groups = [];
var groupsHTML;
var calendarsObj = [];
var monthData = []; //all the events for the month plus some general stuff like ...
var sundayStart = false;
var startHr = 9;
var endHr = 19;
var debugging = 2;
//month = 0-11
var year, month, today; //global values for today's date
//var selectedYear, selectedMonth, selectedDay; // if diff from today 
var view;//to hold the display window, month,week, day
var week;
var firstDoW; //in week and day view we keep a record of the first day, for advancing and retreating

//init on load
window.addEventListener('DOMContentLoaded', async function() {
	
  console.info("running initDevice()");
  await initDevice(); // hs.js
  //we want to render the calendar even if user is signed out
  //set the default view
  view = "month";
  var now = new Date();
  year = now.getFullYear(); //YYYY
  month = now.getMonth(); //0-11
  today = now.getDate(); //DD without leading 0

  //we expect ?eventDate=2022-08-08 &view=week 
  params = getUrlData();
  //we need styling now
  createCSSlinks( cssUrl );

  //render the calendar without data
  if( params.view == 'month' || typeof params.view =='undefined' ) {
      renderMonthTemplate( month, year );
  } 
  else if ( params.view == 'week' ) {
      view = "week";
      if( params.weekNum ) {
          renderWeekTemplate( params.weekNum, DoM, startHr, endHr );
      } 
      else {
        //can't render a week, not enough data, render a month
        renderMonthTemplate( month, year );
      }
  } 
  else if ( params.view == 'day' ) {
    view = "day";
    //render the day
    //need the date
    if( params.date ) {
      renderDayTemplate();
    } 
    else {
      //can't render a day, not enough data, render a month
      renderMonthTemplate( month, year );
    }
  }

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
document.addEventListener('click', async e => {
  //select a month view from header
  if(e.target.classList.contains('#month-name') && view == "week" ) {
    //we are in week or day view, and want month view

  }
  //BACK 1 month
  if( e.target.classList.contains('left-arrow') && view == "month" ) {
    if(debugging == 2 ) console.log("clicking left arrow to go back 1 month");
    //if displayed month is Jan
    if( month == 0 ) {
      month = 11; //Dec
      year--; //reduce yr
    } else {
      month--; //reduce month
    }
    renderMonthTemplate( month, year );
  }
  //FWD 1 month
  if( e.target.classList.contains('right-arrow') && view == "month" ) {
    //if displayed month is Dec
    if( month == 11 ) {
      month = 0; //Jan
      year++; //adv yr
    } else {
      month++; //else adv month
    }
    renderMonthTemplate( month, year ); //nb passing 2 args hopefully sets today as null, so it won't be highlighted 
  }

  //select week view from header
  if( e.target.classList.contains('weekNum') || (e.target.classList.contains('weekHeader') && view == "day") ) {
    view = "week";
    //get week num from elem dataset
    week = e.target.dataset.wk; //global var
    //get first day of the selected week
    var DoM = getFirstDoW( week, year, sundayStart );
    renderWeekTemplate( week, DoM, startHr, endHr );
  }
  //fwd  1 week
  if( e.target.classList.contains('right-arrow') && view == "week" ) {
    //adv week
    week++;
    //get first day of the selected week
    var DoM = getFirstDoW( week, year, sundayStart );
    renderWeekTemplate( week, DoM, startHr, endHr );
  }
  //back 1 week
  if( e.target.classList.contains('left-arrow') && view == "week" ) {
    //reduce week, nb mod 52 does not work as there is no week 0
    if( week == 1 ) {
      week = 52;
      month = 11;
      year--;
    } else {
      week--;
      var d = new Date( year, month, )
    }

    //get first day of the selected week
    var DoM = getFirstDoW( week, year, sundayStart );
    renderWeekTemplate( week, DoM, startHr, endHr );
  }

  //select day view to see the day alone
  if( e.target.classList.contains("dayHeader") ) {
    view = "day";
    //get the day num DoM
    var DoM = e.target.dataset.dom;
    //render the day view
    renderDayTemplate( DoM, startHr, endHr );
  }
  //click a day to open a modal
  if( e.target.classList.contains('weekday') || e.target.classList.contains('weekend') ) {
    //reset the DoM
    today = e.target.dataset.dom; //today is global
    //open a modal
    var container = document.querySelector('#modal-container');
    renderDayEventsModal( container, today );
  }
  if( e.target.id == "open-add-modal" ) {
    if(debugging == 2 ) console.log("you want to add an event, that is nice");
    renderAddEventModal(today); //even though it is global, let's pass it to this function for clarity
  }
  //clicking on/off slider container for all day event or not
	if( e.target.classList.contains("outer") ) {
    //we need the datetime divs in all cases
    var y = document.querySelectorAll('.datetime');

    //clicking the on/off slider button itself, toggle the slideX div class, it is first and only child
    if( e.target.firstElementChild.classList.contains('selected')  ) {
      //turn off all day selector
      e.target.firstElementChild.classList.remove('selected');
      //show day and time inputs
      y.forEach( elem => { elem.classList.remove('hidden') } );
    } else {
      //turn ON all day selector
      e.target.firstElementChild.classList.add('selected');
      //hide day and time inputs
      y.forEach( elem => { elem.classList.add('hidden') } );
    }
  }
  
  //clicking the on/off slider button itself
  if( e.target.classList.contains("sliderX") ) {

      if( e.target.classList.contains('selected') ) {
        //turn OFF all day selector
          e.target.classList.remove('selected');
          //show day and time inputs
          y.forEach( elem => { elem.classList.remove('hidden') } );
      } else {
        //turn ON all day selector
          e.target.classList.add('selected');
          //hide day and time inputs
          y.forEach( elem => { elem.classList.add('hidden') } );
      }
  }
  //add the new event
  if( e.target.id == 'add-btn' ) {
    await addEvent();
  }
});

//this appears in display.js make your mind up ....
async function initApp() {
    
    //set the title
    document.title = "Calendar";

    //fetch groups
    groupsHTML = await getGroups();

    //fetch calendars
    calendarsObj = await fetchCalendars(); //common.js
    
    monthData = await fetchEventsData( month, year ); // false or arr of events in the whole month
    if( monthData && debugging == 2 ) console.log(monthData)
    //render the data...
    renderData( monthData );
}