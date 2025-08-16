started Apr 2022

location  /www/var/brainbox/lib/js/hs/
filename navigation.js
js for navigation on TV with up-down-left-right arrows + enter
this file is included in the header html

refs
  https://developer.samsung.com/smarttv/develop/tizen-net-tv/guides/user-interaction.html

what does it do?
it allows navigation around elem on a webapp UI using keyboard arrows on a TV remote control
it highlights which elem is active to the user
it responds to arrow keys
it responds properly to back button, enter button depending on what the elem is
TV is defined by const TVscreenSize and isTV tests for user agent str and TVscreensize

how does it work?
onload if the device isTV init functions will fire
    get a nodelist of all nav elements into the var navElements
        class = nav-box AND arrowNavElement
        OR
        class passed to the init function
    navElements = []
    we can iterate over the nodelist to find the current
modals 
have a different treatment, because the modal is written and foregrounded,
a new nodelist is created by running initNav()
and the initNav() is run again when modal is closed

active elem
a var "currentNavIndex" keeps track of the index in navElements nodelist corresponding to the active elem
the default starting value is NULL
all webapp UI will have 1 element at any moment which has a class identifying it as the selected elem for nav
the curr selected elem is activated and deactivated by adding/removing the selectedForNav class

CSS classes used
"nav-box" 
"arrowNavElement"
"selectedForNav" => the selected elem currently in focus, it has an index (currentNavIndex)
    the class will add an orange border to the element to show it is active
"navInitElem" => first elem to highlight when any arrow key is first pressed
"modalSpatialNavigationElement" => 

arrow keys
when any arrow key is first pressed it will highlight the first / top box


right arrow
    increase currentNavIndex value by 1
    overflows to the first elem in the next row if starting at the end of a row
    do nothing if it has reached the last index in the nodelist

left arrow
    the opp
down arrow
    it will move to the box underneath
    it will stop at the last box
up arrow
    it will move the the box above
    it will stop at the first box

enter button 
open a new UI if the elem is a link
we can add a tabindex=n attribute to each element we want to navigate over

input elem
if the current elem is an input it will open a virt keyboard when a alpha key is pressed
use element.focus() so that typing will add to the input


initNav

modals

keycodes for remote controls
XF86PlayBack

FIXME
searchBrainboxDomId = 'search-brainbox'; //FIXME this isn't the best way...

FIXME - does the keypress handler clash with other keypress listeners ?
FIXME - when INPUT elem is active the arrow actions do not work
FIXME - sometimes when the send feedback elem is active all arrow actions fail
FIXME - need to check nav classes for other imp apps
    movies
    music
    radio
KEYCODES on SMART TV
https://developer.samsung.com/smarttv/develop/guides/user-interaction/keyboardime.html
Virtual keyboard is of particular interest, as we have to use it
Done   use for inputs => email,number,password,tel,url,text
Go  use for textarea inputs 
Search  use for search type inputs <input type="search" />
Cancel

virtual keyboard is AKA IME
it will come up automatically if a text input or textarea is in focus using focus() JS method
it should disappear if a text input or textarea is not in focus or blur() JS method used on a 
previously focused elem
to hide virtual keyboard
    1. press "Done", "Go", "Search", "Cancel"
    2. press "Back"
virtual keyboard never shows if physical USB / bluetooth keyboard is connected to the TV
