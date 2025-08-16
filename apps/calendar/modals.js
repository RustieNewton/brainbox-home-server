/*
    modals for calendar app
*/

async function fetchEventsData( monthNum, year ) {

    var serverData = new Object();
    serverData.command = "get-month-events";
    serverData.month = monthNum+1; //PHP and MySql uses 1-12, not 0-11
    serverData.year = year;
    //nb if we want another 
    const json = await sendFormData( epUrl, serverData );
    if( json.errors == 'none' ) {
      return json.data;
    } else {
      showSnackBar( json.errors, 3 );
      return false;
    }
}

function renderData( data ) {
    if(debugging == 2 ) console.log("rendering event data");

    //get a list of elements of class weekday or weekend
    var elems = document.querySelectorAll('.weekday, .weekend');
    if( debugging == 2 ) console.log(elems );

    //iter all the events
    for( var i=0; i<data.length; i++ ) {
        //get the day of the month of the event
        var date = new Date( data[i].dtstart );
        var eventDOM = date.getDate(); // ie 1-31
        if(debugging == 2 ) console.log("using this DoM ", eventDOM );

        //iter the day elems
        for( var j=0; j<elems.length; j++ ) {
            if( elems[j].dataset.dom == eventDOM ) {
                //we have a found the elem for the event 
                var div = document.createElement('div');
                //write a title? or just create a nice little coloured square?
                div.dataset.eventid = data[i].eventID;
                div.textContent = data[i].title;
                //append it
                elems[j].appendChild(div);
                //break the j loop
                break;
            }
        }
    }
}
function writeCalendarOptions( data ) {
	//get the container
    var container = document.querySelector('#calendar-select');
    for (var i=0; i<data.length; i++ ) {
        //add "Choose" option
        if(i == 0 ) {
            var optionElem = document.createElement('option');
            optionElem.value =0;
            optionElem.textContent = `Choose`;
            container.appendChild(optionElem);        
        }
        //add option for each data point
        var optionElem = document.createElement('option');
        optionElem.value = data[i].calendarID;
        //optionElem.dataset.calendarid = data[i].calendarID;
        optionElem.textContent = data[i].calendarName;
        container.appendChild(optionElem);
    }
}
function renderSelectDateModal() {
    const modalHTML = `
    <!-- MODALS  select a new date modal -->
    <div id="select-date-modal" class="bb-modal-container test" >
        <div class="bb-modal-content">
            <span class="closeModalBtn"  >&times;</span>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2021-01-01&amp;view=month"><div class=monthSelector>2021</div></a>

            <a href="/apps/calendar/displayCalendar.php?eventDate=2022-01-01&amp;view=month"><div class=monthSelector>Jan</div></a>
            <a href="displayCalendar.php?eventDate=2022-02-01&amp;view=month"><div class=monthSelector>Feb</div></a>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2022-03-01&amp;view=month"><div class=monthSelector>Mar</div></a>
            <a href="displayCalendar.php?eventDate=2022-04-01&amp;view=month"><div class=monthSelector>Apr</div></a>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2022-05-01&amp;view=month"><div class=monthSelector>May</div></a>
            <a href="displayCalendar.php?eventDate=2022-06-01&amp;view=month"><div class=monthSelector>Jun</div></a>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2022-07-01&amp;view=month"><div class=monthSelector>Jul</div></a>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2022-08-01&amp;view=month"><div class=monthSelector>Aug</div></a>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2022-09-01&amp;view=month"><div class=monthSelector>Sep</div></a>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2022-10-01&amp;view=month"><div class=monthSelector>Oct</div></a>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2022-11-01&amp;view=month"><div class=monthSelector>Nov</div></a>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2022-12-01&amp;view=month"><div class=monthSelector>Dec</div></a>
            <a href="/apps/calendar/displayCalendar.php?eventDate=2023-01-01&amp;view=month "><div class=monthSelector>2023</div></a>
        </div>
    </div>`;
    return modalHTML;

}
function renderCalendarsModal() {
    const modalHTML = `
    <!-- calendar select and colour modal -->
    <div id="calendars-modal" class="bb-modal-container hidden"  >
        <div class="bb-modal-content">
        <span class="closeModalBtn" onclick="toggleModal('calendars-modal')" >&times;</span>
        <!-- a table of calendars to click and colour and delete -->
        
        <input type="text" id="newCalendarName"  placeholder="add a new calendar name" />
        <button type="button" id="add-new-calendar-btn" class="bb-btn  colour2 textcolour5" >Add</button>

        </div>
    </div>`;
    return modalHTML;
}
function renderAddEventModal(DoM) {
    //get the selected date in a form which elem type=date understands
    //add 1 to js month num
    var zeroedMonth = month + 1;
    zeroedMonth = appendLeadingZeros( zeroedMonth );
    var zeroedDoM = appendLeadingZeros(DoM);
    var date = `${year}-${zeroedMonth}-${zeroedDoM}`;
    
    const modalHTML = `
    <!-- calendar event modal -->
    <div id="modal-container" class="bb-modal-container test">	

        <div class="bb-modal-content">

            <button id="add-btn"    type="button"  class="bb-btn  colour4 textcolour5">Add</button>
            <span class="closeModalBtn" >&times;</span>

            <!-- calendar modal FORM begins here -->
            <form id="calendarEdit" name="eric" >

                <input id="title" type="text" class="bb-input" placeholder="Add a subject or title" autocomplete="off" />

                <legend>Whose calendar?</legend>
                <select id="calendar-select" class="bb-select"></select>

                <!-- ALL DAY switch -->
                <legend>All day event?</legend>
                <div class="slider-container">
                    <span >Off</span>
                    <div class="outer">
                    <div class="sliderX"></div>
                    </div>
                    <span>On</span>
			 </div>
                <div >
                    <input id="d1"  type="date" value="${date}" 	  />
                    <input id="t1"  type="time" value="00:00"  class="datetime"  />
                </div>
                <div >
                    <input id="d2" type="date" value="${date}"  />
                    <input id="t2" type="time" value="00:00"  class="datetime" />
                </div>

                <legend>How does it repeat?</legend>
                <select name="freq" id="freq-select" >
                    <option value="NONE" selected >It doesn't</option>
                    <option value="DAILY">Daily</option>
                    <option value="WEEKLY">Weekly</option>
                    <option value="MONTHLY">Monthly</option>
                    <option value="YEARLY">Yearly</option>
                </select>

                <div id="interval-div" class="hidden" >
                    <!-- choose repeat every n  days etc -->
                    <span>Every</span> <input id="interval" type="number" value="1" > <span id="interval-period-label" ></span>
                </div>

                <div  id="gridOfOneWeek" class="hidden" >
                    <table>
                    <tr>
                        <td class="rr" data-weekday=MO >MON</td>
                        <td class="rr" data-weekday=TU >TUE</td>
                        <td class="rr" data-weekday=WE >WED</td>
                        <td class="rr" data-weekday=TH >THU</td>
                        <td class="rr" data-weekday=FR >FRI</td>
                        <td class="rr" data-weekday=SA >SAT</td>
                        <td class="rr" data-weekday=SU >SUN</td>
                    </tr>
                    </table>
                    <p>Click one or more day of the week</p>
                </div>

                <!-- select list to change html display -->
                <select id="monthly-select" class="hidden" >
                    <option value="0" >Choose?</option>
                    <option value="gridOfMonthdays">on these day(s)</option>
                    <option value="gridOfWeeks">on these weekday(s)</option>
                </select>

                <div id="gridOfMonthdays" class="hidden" >
                <table>
                <tr><td class="dd" data-day=1 >1</td><td class="dd" data-day=2 >2</td><td class="dd" data-day=3 >3</td><td class="dd" data-day=4 >4</td>
                <td class="dd" data-day=5 >5</td><td class="dd" data-day=6 >6</td><td class="dd" data-day=7 >7</td><td class="dd" data-day=8 >8</td></tr>
                <tr><td class="dd" data-day=9 >9</td><td class="dd" data-day=10 >10</td><td class="dd" data-day=11 >11</td><td class="dd" data-day=12 >12</td>
                <td class="dd" data-day=13 >13</td><td class="dd" data-day=14 >14</td><td class="dd" data-day=15 >15</td><td class="dd" data-day=16 >16</td></tr>
                <tr><td class="dd" data-day=17 >17</td><td class="dd" data-day=18 >18</td><td class="dd" data-day=19 >19</td><td class="dd" data-day=20 >20</td>
                <td class="dd" data-day=21 >21</td><td class="dd" data-day=22 >22</td><td class="dd" data-day=23 >23</td><td class="dd" data-day=24 >24</td></tr>
                <tr><td class="dd" data-day=25 >25</td><td class="dd" data-day=26 >26</td><td class="dd" data-day=27 >27</td><td class="dd" data-day=28 >28</td>
                <td class="dd" data-day=29 >29</td><td class="dd" data-day=30 >28</td><td class="dd" data-day=31 >31</td><td class="dd" ></td></tr>
                </table>
                <p>select one or more weekdays</p>
                </div>

                <div id="gridOfWeeks" class="hidden" >
                <table>
                <tr><td>1st</td><td>2nd</td><td>3rd</td><td>4th</td><td>last</td></tr>
                <tr><td class="tq" data-dow=1MO>MO</td><td class="tq" data-dow=2MO>MO</td><td class="tq" data-dow=3MO>MO</td>
                    <td class="tq" data-dow=4MO>MO</td><td class="tq" data-dow=-1MO>MO</td></tr>
                <tr><td class="tq" data-dow=1TU>TU</td><td class="tq" data-dow=2TU>TU</td><td class="tq" data-dow=3TU>TU</td>
                    <td class="tq" data-dow=4TU>TU</td><td class="tq" data-dow=-1TU>TU</td></tr>
                <tr><td class="tq" data-dow=1WE>WE</td><td class="tq" data-dow=2WE>WE</td><td class="tq" data-dow=3WE>WE</td>
                    <td class="tq" data-dow=4WE>WE</td><td class="tq" data-dow=-1WE>WE</td></tr>
                <tr><td class="tq" data-dow=1TH>TH</td><td class="tq" data-dow=2TH>TH</td><td class="tq" data-dow=3TH>TH</td>
                    <td class="tq" data-dow=4TH>TH</td><td class="tq" data-dow=-1TH>TH</td></tr>
                <tr><td class="tq" data-dow=1FR>FR</td><td class="tq" data-dow=2FR>FR</td><td class="tq" data-dow=3FR>FR</td>
                    <td class="tq" data-dow=4FR>FR</td><td class="tq" data-dow=-1FR>FR</td></tr>
                <tr><td class="tq" data-dow=1SA>SA</td><td class="tq" data-dow=2SA>SA</td><td class="tq" data-dow=3SA>SA</td>
                    <td class="tq" data-dow=4SA>SA</td><td class="tq" data-dow=-1SA>SA</td></tr>
                <tr><td class="tq" data-dow=1SU>SU</td><td class="tq" data-dow=2SU>SU</td><td class="tq" data-dow=3SU>SU</td>
                    <td class="tq" data-dow=4SU>SU</td><td class="tq" data-dow=-1SU>SU</td></tr>
                </table>
                <p>select one or more days</p>
                </div>

                <select id="yearly-select" class="hidden" >
                <option selected >Choose what day of the year</option>
                <option value="gridOfMonthdays-year" >On this day of the month</option>
                <option value="gridOfWeeks-year" >On this month and day of the week</option>
                </select>

                <!-- container for yearly grids TODO I CANNOT get the fucking grids into inline, they INSIST on being in blocks ... -->

                <table id="gridOfMonths" class="hidden"  >
                <tr><td class="gg" data-mnth=1>JAN</td><td class="gg" data-mnth=4>APR</td><td class="gg" data-mnth=7>JUL</td><td class="gg" data-mnth=10>OCT</td></tr>
                <tr><td class="gg" data-mnth=2>FEB</td><td class="gg" data-mnth=5>MAY</td><td class="gg" data-mnth=8>AUG</td><td class="gg" data-mnth=11>NOV</td></tr>
                <tr><td class="gg" data-mnth=3>MAR</td><td class="gg" data-mnth=6>JUN</td><td class="gg" data-mnth=9>SEP</td><td class="gg" data-mnth=12>DEC</td></tr>
                </table>		

                <table id="gridOfMonthdays-year" class="hidden" >
                <tr><td class="dd" data-day=1 >1</td><td class="dd" data-day=2 >2</td><td class="dd" data-day=3 >3</td><td class="dd" data-day=4 >4</td>
                <td class="dd" data-day=5 >5</td><td class="dd" data-day=6 >6</td><td class="dd" data-day=7 >7</td><td class="dd" data-day=8 >8</td></tr>
                <tr><td class="dd" data-day=9 >9</td><td class="dd" data-day=10 >10</td><td class="dd" data-day=11 >11</td><td class="dd" data-day=12 >12</td>
                <td class="dd" data-day=13 >13</td><td class="dd" data-day=14 >14</td><td class="dd" data-day=15 >15</td><td class="dd" data-day=16 >16</td></tr>
                <tr><td class="dd" data-day=17 >17</td><td class="dd" data-day=18 >18</td><td class="dd" data-day=19 >19</td><td class="dd" data-day=20 >20</td>
                <td class="dd" data-day=21 >21</td><td class="dd" data-day=22 >22</td><td class="dd" data-day=23 >23</td><td class="dd" data-day=24 >24</td></tr>
                <tr><td class="dd" data-day=25 >25</td><td class="dd" data-day=26 >26</td><td class="dd" data-day=27 >27</td><td class="dd" data-day=28 >28</td>
                <td class="dd" data-day=29 >29</td><td class="dd" data-day=30 >28</td><td class="dd" data-day=31 >31</td><td class="dd" ></td></tr>
                <tr><th colspan=8 >select one or more weekdays</th></tr>
                </table>

                <table  id="gridOfWeeks-year" class="hidden" >
                <tr><td>1st</td><td>2nd</td><td>3rd</td><td>4th</td><td>last</td></tr>
                <tr><td class="tq" data-dow=1MO>MO</td><td class="tq" data-dow=2MO>MO</td><td class="tq" data-dow=3MO>MO</td>
                    <td class="tq" data-dow=4MO>MO</td><td class="tq" data-dow=-1MO>MO</td></tr>
                <tr><td class="tq" data-dow=1TU>TU</td><td class="tq" data-dow=2TU>TU</td><td class="tq" data-dow=3TU>TU</td>
                    <td class="tq" data-dow=4TU>TU</td><td class="tq" data-dow=-1TU>TU</td></tr>
                <tr><td class="tq" data-dow=1WE>WE</td><td class="tq" data-dow=2WE>WE</td><td class="tq" data-dow=3WE>WE</td>
                    <td class="tq" data-dow=4WE>WE</td><td class="tq" data-dow=-1WE>WE</td></tr>
                <tr><td class="tq" data-dow=1TH>TH</td><td class="tq" data-dow=2TH>TH</td><td class="tq" data-dow=3TH>TH</td>
                    <td class="tq" data-dow=4TH>TH</td><td class="tq" data-dow=-1TH>TH</td></tr>
                <tr><td class="tq" data-dow=1FR>FR</td><td class="tq" data-dow=2FR>FR</td><td class="tq" data-dow=3FR>FR</td>
                    <td class="tq" data-dow=4FR>FR</td><td class="tq" data-dow=-1FR>FR</td></tr>
                <tr><td class="tq" data-dow=1SA>SA</td><td class="tq" data-dow=2SA>SA</td><td class="tq" data-dow=3SA>SA</td>
                    <td class="tq" data-dow=4SA>SA</td><td class="tq" data-dow=-1SA>SA</td></tr>
                <tr><td class="tq" data-dow=1SU>SU</td><td class="tq" data-dow=2SU>SU</td><td class="tq" data-dow=3SU>SU</td>
                    <td class="tq" data-dow=4SU>SU</td><td class="tq" data-dow=-1SU>SU</td></tr>
                <tr><th colspan=5 >select one or more days</th></tr>
                </table>

                <!-- clones of gridOfWeeks and gridOfMonthdays goes here I hope  
                I CANNOT GET THIS TO WORK, 28 NOV 2019
                    <div id="yearly-appended-grid" ></div>
                -->

                <!-- ENDS WHEN ? -->
                <div id="itEndsDiv" class="hidden" >

                    <legend>When does it end?</legend>
                    <select id="event-end-select" >
                        <option value="never" selected >Never</option>
                        <option value="after">After</option>
                        <option value="date">On this date</option>
                    </select>

                    <div id="count-div" class="hidden" >
                        <input  id="count" type="number"  />                        
                    </div>

                    <div id="until-div" class="hidden" >
                        <input  id="until" type="date"   />
                    </div>

                </div>
                <!-- end repeating inputs -->

                <legend>Description:</legend>
                <input id="description" class="bb-input"  autocomplete="off" />

                <legend>Person?</legend>
                <input id="personID" class="bb-input" list="datalist-container" placeholder="type to search a name" />

                <legend>Website link:</legend>
                <input id="url" type="url"  placeholder="paste a new or changed website here" class="bb-select"  autocomplete="off" />

                <legend>Freeform tags:</legend>
                <input id="tags"  class="bb-input"  autocomplete="off"  />

                <legend>Class</legend>
                <select id="class" class="bb-select">
                    <option value="PRIVATE" selected >Private</option>
                    <option value="PUBLIC" >Public</option>
                    <option value="CONFIDENTIAL" >Confidential</option>
                </select>

                <legend>Status</legend>
                <select id="status" class="bb-select">
                    <option value="CONFIRMED" selected >Confirmed</option>
                    <option value="TENTATIVE" >Tentative</option>
                    <option value="CANCELLED" >Cancelled</option>
                </select>

            </form>

    </div>

    </div>`;
    var container = document.querySelector('#modal-container');
    removeChildren( container );
    container.innerHTML = modalHTML;

    //render calendars
    writeCalendarOptions(calendarsObj); //FIXME cld pass calendar select elem as well

    //close modal listener
    document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
    //FIXME listeners for modal buttons, and clicks esp fro repeating events

}
function renderDayEventsModal(container, DoM) {

    //modal
    var html = `    
    <div id="modal-container" class="bb-modal-container test">	

        <div class="bb-modal-content">

            <button id="open-add-modal"    type="button"  class="bb-btn  colour4 textcolour5">Add</button>
            <span class="closeModalBtn" >&times;</span>
            <div id="day-events-list" ></div>
            </div>

    </div>`;

    container.innerHTML = html;
    //FIXME read the data for the day, which we already have
    //we collected a months worth of events on load
    //read for the day in question, loop events in the arr
    //render them nicely
    for( var i=0; i<monthData; i++ ) {
        if(debugging == 2 ) console.log("event data is ", monthData[i] );
        //if the event matches the day rendered, add it to modal
        var eventContainer = document.querySelector('#day-events-list');
        var eventDiv = document.createElement('div');
        eventDiv.textContent = `${monthData[i].dtstart}-${monthData[i].dtend} ${monthData[i].title}`;
        eventContainer.appendChild(eventDiv);
    }
    //move on
    //close modal listener
    document.querySelector('.closeModalBtn').addEventListener('click', closeModal );
    return;

}
//month
function renderMonthTemplate( month, year ) {
    //nb pass today=null
    //we will always have a whole month of data FOR THE MONTH
    //from the server, we will save it to a global arr
    //therefore it is always avail when rendering

    //first we should clear the container
    removeChildren( document.querySelector('#calendar-container') );

    //add the month name to the corr div
    document.querySelector('#month-name').textContent = `${longMonthNames[month]} ${year}`;

    //num of days in the month from month + year
    var numDays = getDaysInMonth( month, year );

    //init day of the month 
    var DoM = 1;
    // get the week of the year for the first day of the month using month + year 
    var WoY = getWeekNum( year, month, DoM ); 
    //check if we are rendering the current month
    var now = new Date();
    //set today default
    var today = null;
    if( now.getMonth() == month ) {
        //the month passed to this function is the current month
        today = now.getDate();
    } 

    //init the DoW for the first DoM
    var startingWeekdayIndex = getStartIndex( month, year, sundayStart );

    var numWeeks = getNumOfWeeks(startingWeekdayIndex);

    var renderNow = false;
    //0-4 or 0-5
    for( var i=0; i<numWeeks; i++ ) {

        //0-6
        //our days of the week are in hs.js as an arr
        //longWeekdays, shortWeekdays
        for( var j=0; j<shortWeekdays.length; j++ ) {

            if( j == 0 ) {
                renderHeader( WoY );
            }
            if( DoM > numDays ) renderNow = false;
            if( renderNow == false && j == startingWeekdayIndex ) {
                renderNow = true;
            }
            if(renderNow && DoM <= numDays ) {
                //create a date YYYY-MM-DD poss UNIX
                renderDay( today, shortWeekdays[j], DoM, WoY );
                DoM++;
            } else {
                renderBlank( shortWeekdays[j], WoY );
            }

        }
        WoY++;
    }
    //set the class to the one we want for displaying a month, rather than a week or a day
    document.querySelector('#calendar-container').classList.add("calendar-month-container");

}
function renderHeader( WoY ) {
    /*
    <div class="weekNum" >Week 35</div>
    */
    var container = document.querySelector('#calendar-container');
    var header = document.createElement('div');
    header.dataset.wk = WoY;
    header.classList.add('weekNum'); 
    header.textContent = `Week ${WoY}`;
    container.appendChild(header);
    return;
}
function renderBlank( dayName, WoY ) {
        /*
        <div data-date="2022-08-29" data-wk="35" class="weekday">
            <label class="day-label">Mon</label>
        </div>
        */

        var container = document.querySelector('#calendar-container');
        var dayDiv = document.createElement('div');
        dayDiv.classList.add('blankday');

/*        if( dayName == "Sat" ) {
           dayDiv.classList.add('weekend');
       } else {
           dayDiv.classList.add('weekday');
       }
 */       
        //dayDiv.dataset.wk = WoY;
        //dayDiv.dataset.date = date;
        var label = document.createElement('label');
        //label.classList.add('day-label'); // we could do this in one with css
        label.textContent = `${dayName}`;
        dayDiv.appendChild(label);
        container.appendChild(dayDiv);
        return;

}
function renderDay( today, dayName, DoM, WoY ) {
        /*
        <div data-date="2022-08-29" data-wk="35" class="weekday">
            <label class="day-label">Mon 29</label>
        </div>
        */

        var container = document.querySelector('#calendar-container');
        var dayDiv = document.createElement('div');
        if(dayName == "Sat" || dayName == "Sun" ) {
            dayDiv.classList.add('weekend');
        } else {
            dayDiv.classList.add('weekday');
        }
        dayDiv.dataset.wk = WoY;
        dayDiv.dataset.dom = DoM;

        //if the rendered day is today, style it blue with "active" class
        if( today == DoM ) dayDiv.classList.add('active');

        var label = document.createElement('label');
        //label.classList.add('day-label'); // we could do this in one with css
        label.textContent = `${dayName} ${DoM}`;
        dayDiv.appendChild(label);
        container.appendChild(dayDiv);
        return;
}
function getWeekNum( year, month, day ) {
    currentdate = new Date(year,month,day);
    var oneJan = new Date(year,0,1);
    var numberOfDays = Math.floor((currentdate - oneJan) / (24 * 60 * 60 * 1000));
    var result = Math.ceil(( currentdate.getDay() + 1 + numberOfDays) / 7);
    if( debugging == 2 ) console.log(`The week number of the current date (${currentdate}) is ${result}.`);
    return result;
}
function getDaysInMonth( month, year ) {
    let d = new Date(year, month+1, 0);
    return d.getDate();
}
function getStartIndex( month, year, sundayStart ) {
    var index;
    var dayOne = new Date( year, month, 1 );
    //use getDay()  // Sunday - Saturday : 0 - 6 
    index = dayOne.getDay();
    if( sundayStart === false ) {
        //Monday starts the week, adj js getDay() index which starts Sunday=0
        index = ( index+6 ) % 7;
    }
    return index;
}
function getNumOfWeeks(index) {
    //number of weeks, maybe 5 or 6
    //i think if day 1 is fri -sun we will need 6 cols of weeks
    //35 days in 5 cols of 7
    //max num of days = 31, leaving 4
    //if Saturday is first day of the month, the index is 5 and we need 6 cols
    var numWeeks = 5;
    if( index > 4) { //or index >= 5
        numWeeks++;
    }
    return numWeeks;
}

//week
function renderWeekTemplate( weekNum, DoM, startHr, endHr ) {
    //select the container
    var container = document.querySelector('#calendar-container');
    //change the class to a week class with css grid
    container.classList = ""; // or className = "", there is no method()
    container.classList.add("calendar-week-container"); // FIXME need to handle varying numbers of hours in the window
    //clear the container
    removeChildren( container );
    
    //write the header "Week 32" into the place where we write month and year, we might want to rename this id
    renderWeekHeader( document.querySelector('#cal-header'), weekNum );

    for( var i=0; i<shortWeekdays.length; i++ ) {
        //don't render if the month has ended
        if( DoM > 31 ) break;

        //add a day col header
        renderDayHeader( container, shortWeekdays[i], DoM );
        //init the hr cntr
        var j = startHr;
        //render hours 9 - 19, or startHr to endHr
        for( j; j<=endHr; j++ ) {
            renderHour( container, j );
        }
        //adv the day of month
        DoM++;
    }

}
function renderWeekHeader( container, weekNum ){
    //if we already have a week header, eg we are now in week view or day view
    if( document.querySelector('.weekHeader') ) {
        //just change the text
        document.querySelector('.weekHeader').textContent = `Week ${weekNum}`;
        document.querySelector('.weekHeader').dataset.wk = weekNum;
        return;
    }
    //no existing header, create one
    var header = document.createElement('div');
    header.classList.add('weekHeader');
    header.textContent = `Week ${weekNum}`;
    header.dataset.wk = weekNum;
    container.appendChild(header);
    return;
}
function renderDayHeader( container, DoW, DoM ) {
    /*
        var hrDiv = document.createElement('div');
        hrDiv.classList.add('hour-container');
        var label = document.createElement('label');
        label.classList.add('hour-label');
        //add leading 0 to startHr
        var hour = appendLeadingZeros(startHr);
        label.textContent = hour;
        hrDiv.appendChild(label);
        container.appendChild(hrDiv);
     */
    var header = document.createElement('div');
    header.classList.add('dayHeader');
    //make the class "active" if the rendered day is today
    if( DoM == today ) {
        header.classList.add("active");
    }
    var span = document.createElement('span');
    span.textContent = `${DoW} ${DoM}`;
    span.dataset.dom = DoM;
    header.appendChild(span);
    container.appendChild(header);

    //add the all day div
    var allday = document.createElement('div');
    allday.classList.add('hour-container');
    var label = document.createElement('label');
    label.textContent = `All day`;
    allday.appendChild(label);
    container.appendChild(allday);
    return;
}
function renderHour( container, startHr ) {
    /*
        <div class="hour-container" data-date="2022-08-29" >
            <label class="hour-label">09</label>
        </div>
    */
    var hrDiv = document.createElement('div');
    hrDiv.classList.add('hour-container');
    var label = document.createElement('label');
    label.classList.add('hour-label');
    //add leading 0 to startHr
    var hour = appendLeadingZeros(startHr);
    label.textContent = hour;
    hrDiv.appendChild(label);
    container.appendChild(hrDiv);
    return;
}

//day
function renderDayTemplate( DoM, DoW, startHr, endHr ) {
    const container = document.querySelector('#calendar-container');
    //set the corr class
    container.classList = "";
    container.classList.add("calendar-day-container");
    //add a day header
    /*         
    <div class="dayHeader" >
        Mon 29
    </div>
     */
    var header = document.createElement('div');
    header.classList.add('dayHeader');
    header.textContent = `${DoW} ${DoM}`;
    container.appendChild(header);

    //cycle the hours
    var i=startHr;
    for( var i; i<=endHr; i++ ) {
        renderHour( container, i );
    }
}
function getFirstDoW( weekNum, year, sundayStart ) {
    var days = weekNum * 7; // 231 for wk 33
    //adj for the first week which may be less than 7 days
    var oneJan = new Date( year, 0, 1 );
    oneJanDoW = oneJan.getDay(); // sun=0 Sat=6

    //FIXME if sundayStart is true the following needs to be adjusted again
    if( sundayStart === false ){
        if( oneJanDoW == 1 ) {
            //no adj
        } 
        if( oneJanDoW == 2 ) {
            //1 Jan was Tues
            //we have 6 days in our first week, so deduct 1 days from our days est
            days = days -1; 
        }
        if( oneJanDoW == 3 ) {
            //1 Jan was Wed
            //we have 5 days in our first week, so deduct 2 days from days est
            days = days -2;
        }
        if( oneJanDoW == 4 ) {
            //1 Jan was Thu
            //we have 4 days in our first week, so deduct 3 days from days est
            days = days -3;
        }
        if( oneJanDoW == 5 ) {
            //1 Jan was Fri
            //we have 3 days in our first week, so deduct 4 days from days est
            days = days -4;
        }
        if( oneJanDoW == 6 ) {
            //1 Jan was Sat
            //we have 2 days in our first week, so deduct 5 days from days est
            days = days -5;
        }
        if( oneJanDoW == 0 ) {
            //1 Jan was Sun
            //we have 1 days in our first week, so deduct 6 days from days est
            days = days -6;
        }
    
    }
    oneJan.setDate( oneJan.getDate() + days );
    return oneJan.getDate();

    //    var ms = DoY * 24 * 3600 * 1000;
    //    var firstDayUNIX = Math.floor( ms + oneJan );
        //get the date obj for this UNIX time
    //    var firstDoW = new Date( firstDayUNIX );
        //return the DoM number
    //    return firstDoW.getDate();

}
function getDayOfYear( year, month, day ) {
    //month 0-11
    var now = new Date( year, month, day );
    var start = new Date( year, 0, 0 );
    var diff = (now - start) + ((start.getTimezoneOffset() - now.getTimezoneOffset()) * 60 * 1000);
    var oneDay = 1000 * 60 * 60 * 24;
    var dayNum = Math.floor(diff / oneDay);
    console.log('Day of year: ' + dayNum );
    return dayNum;
}

async function addEvent() {
        //validate
        if( isInvalidInput( document.querySelector('#title') ) ) return;
        if( isInvalidInput( document.querySelector('#calendar-select') ) ) return;
    
        //collect data
        var serverData = new Object();
        serverData.command = "add-event";
        serverData.deviceID = ""; // FIXME can we id this device ??
        serverData.title = document.querySelector('#title').value;
        serverData.calendarID = document.querySelector('#calendar-select').value;
        //collect datetime data
        if( document.querySelector('.sliderX').classList.contains('selected') ) {
          //all day event
          serverData.isAllday = true;
          //we have the day month and year in global var
          //nb in the form 2022-9-8 which is ok for sql
          //nb month var is js format 0-11, therefore add 1 for sql 1-12
          serverData.dtstart = `${year}-${month+1}-${today}`; //need the date not the time
          serverData.dtend = `${year}-${month+1}-${today}`;
        } 
        else {
          //timed ev
          var d1 = document.querySelector('#d1').value; //rtns 2022-9-5 which is ok for sql
          var t1 = document.querySelector('#t1').value;
          var d2 = document.querySelector('#d2').value;
          var t2 = document.querySelector('#t2').value;
          serverData.dtstart = `${d1} ${t1}`;
          serverData.dtend = `${d2} ${t2}`; 
          serverData.isAllday = false;
        }
        serverData.freq = document.querySelector('#freq-select').value;
        if( serverData.freq != 'NONE' ) {
          //we have repeating data, collect it
    
        }
        //FIXME make this content editable RTE 
        serverData.description = document.querySelector('#description').value;
        serverData.personID = document.querySelector('#personID').value; // or dataset for id
        serverData.url = document.querySelector('#url').value;
        serverData.tags = document.querySelector('#tags').value;
        serverData.class = document.querySelector('#class').value;
        serverData.status = document.querySelector('#status').value;
    
        //send 
        if(debugging == 2 ) console.log("sending this data ", serverData );
        const json = await sendFormData( epUrl, serverData );
        //handle reply
        if( json.errors == 'none' ) {
            if( debugging == 2 ) console.log("no errors");
            //add event to local arr monthData
            console.log("event insert id is ", json.insertID );
            for(var i=0; i<calendarsObj.length; i++ ) {
                if(calendarsObj[i].calendarID == serverData.calendarID ) {
                    serverData.calendarName = calendarsObj[i].calendarName;
                    serverData.groupID = calendarsObj[i].groupID;
                    serverData.groupPermissions = calendarsObj[i].groupPermissions;
                }
            }
            serverData.eventID = json.insertID;
            //add the event to month data
            monthData.push(serverData);

            //render the calendar - which format
            if( view == "month") {
                renderMonthTemplate( month, year )
            } else if ( view == "week") {
                renderWeekTemplate( weekNum, DoM, startHr, endHr );
            } else {
                renderDayTemplate(DoM, Dow, startHr, endHr );
            }
            
            //close modal
            closeModal();
          
        } 
        else {
          showSnackBar("I could not add the event ", json.errors );
          if( debugging == 2 ) console.log(json.errors);
        };
    
}