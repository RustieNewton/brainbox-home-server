/*

*/

//is it a TV?
const TVscreenSize = 2000; // 2000 for a tv
var isTV = navigator.userAgent.match(/SMART-TV/) || window.screen.width >= TVscreenSize ? true: false; 
//fullscreen flag, fullscreen API not avail on TV, go figure
var isFullscreen = false;
//debug output flag
const debugTV = true;

//def remote control keys we want to respond to
//  consider these too
// XF86AudioStop
// XF86PreviousChapter rewind
// XF86AudioRewind
// XF86AudioPause
// XF86NextChapter
// XF86AudioNext
// X86AudioPlay

const keyMap = {
    enter: "Enter",
    select: "Select",
    cancel: "Cancel", /* keyCode = 65385 */
    done: "Done" /* keyCode = 65376 */,
    search: "Search",
    back: "XF86Back",
    arrowUp: "ArrowUp",
    arrowDown: "ArrowDown",
    arrowLeft: "ArrowLeft",
    arrowRight: "ArrowRight",
    playback: "XF86PlayBack"
};
const allKeyValues = Object.values(keyMap);
var currentlyAllowedKeyCodes = allKeyValues;
const arrowKeyMap = {
    arrowUp: "ArrowUp",
    arrowDown: "ArrowDown",
    arrowLeft: "ArrowLeft",
    arrowRight: "ArrowRight"
}
const arrowKeyObj = Object.values(arrowKeyMap);

//def nav elements and control classes
var navElements = []; // nodelist of nav elements
var indexDuringModal = null; // tabindex of previous action. This is required to store the tab index of the modal
var currentNavIndex = false; // tabindex of curr select element
var navInitElemIndex = null;

var numColumns;
var isGridLayout;

const spatialNavigationInitClassName = "navInitElem";
const spatialNavigationSelectedElemClassName = "selectedForNav";
const modalSpatialNavigationClassName = 'modalSpatialNavigationElement'; //classname for modals

const inputTypes = ["text","password","search","url","time","date","month","week","tel","range","number","email"];

//init
window.addEventListener('DOMContentLoaded', () => {
    if( isTV ) initSpatialNavigation(); // no arg provided when first loading
    if( isTV ) document.body.style.cursor = "none"; //hide the cursor
});
//keypress logic
window.addEventListener('keydown', e => {

    //exit if not TV
    if( isTV == false ) return;

    //ignore nav keys while in fullscreen mode
    if( isFullscreen && e.key != allKeyValues.back ) return;

    //prevent default 
    //=> arrow key scrolling (default action for arrow keys, up and down)
    if(currentlyAllowedKeyCodes.includes(e.key)) {
        e.preventDefault();
    }

    //show keycodes while debugging
    if(  !currentlyAllowedKeyCodes.includes(e.key) ) {
        if( document.querySelector('#snackbar') ) showSnackBar(`key value is => ${e.key}`, 3 );
        console.info(`key value is => ${e.key}`);
    }

    //on FIRST arrow keypress of any kind high light brainbox logo top left, then exit
    if( currentNavIndex === false && currentlyAllowedKeyCodes.includes(e.key) ) {
        console.log("FIRST arrow keypress");
        //highlight first elem on first arrow key
        currentNavIndex = 0;
        navElements[currentNavIndex].classList.add(spatialNavigationSelectedElemClassName);
        //do nothing else
        return;
    }

    //move index and change highlight and focus if arrow keys
    //FIXME use this instad of the block below TO BE CONTINUED  THIS REALLY NEEDS CHANGING GET A GRIP
    if( arrowKeyObj.includes(e.key)) {
        console.info("pressing an arrow key, move the index ", e.key );

        //save the current index
        //let currentElem = getCurrentNavElement();
        //change highlight
        //change focus

        //move index
        switch( e.key ) {
            case keyMap.arrowUp:
                console.log( "arrow up");
                //up index function here

                break;
            case keyMap.arrowDown:
                console.log("arrow down");
                //down index function here

                break; 
            case keyMap.arrowLeft:
                console.log("arrow left");
                //left index function here

                break; 
            case keyMap.arrowRight:
                console.log("arrow right");
                //right index function here

                break; 
        }
        //get new elem
        //change highlight
        //change focus
        //return;
    }

    if( e.key === keyMap.arrowUp ) {

        //we are at the top, focus on logo, do nothing
        if ( currentNavIndex == 0 ) return;
        let currentElem = getCurrentNavElement();

        //rm spatial nav highlight class
        removeHighlight( currentElem );

        //blur if text input
        unfocusTextInput( currentElem );

        //mv the index
        if( isGridLayout ) {
            currentNavIndex = currentNavIndex - numColumns;
            //sanity check, stop at 0
            if( currentNavIndex < 0 ) {
                currentNavIndex = 0;
            }
        } 
        else {
            currentNavIndex = currentNavIndex - 1;
        }

        //get new nav elem
        let newElem = getCurrentNavElement();

        //focus new elem if txt
        //focusTextInput( newElem );

        //set the new elem to have spatial nav highlight class
        addHighlight( newElem );

        //bring it into view if it is hidden, even on a TV
        newElem.scrollIntoView(true);
    }
    if( e.key === keyMap.arrowDown  ) {

        //after first arrow key (indx = 0 ) find nav init elem, and exit
        if( currentNavIndex == 0 ) {
            console.info("currentNavIndex is ", currentNavIndex );
            //rm highlight from logo, curr elem
            navElements[currentNavIndex].classList.remove(spatialNavigationSelectedElemClassName);
            //set index to nav init elem
            currentNavIndex = navInitElemIndex;
            //highlight INIT elem
            navElements[currentNavIndex].classList.add(spatialNavigationSelectedElemClassName);

            //focus new elem if txt
            focusTextInput( navElements[currentNavIndex] );

            //do nothing else
            return;
        }
        //we are at the bottom, go no further
        if( currentNavIndex >= navElements.length - 1 ) {
            if(debugTV) console.log("you have reached the bottom");
            //do nothing more
            return;
        }

        //handle other movements
        let currentElem = getCurrentNavElement();

        //blur if text input
        unfocusTextInput( currentElem );

        //rm nav highlight from current elem
        removeHighlight( currentElem );

        //mv the index
        if( isGridLayout ) {
            currentNavIndex = currentNavIndex + numColumns;
        } 
        else {
            currentNavIndex = currentNavIndex + 1;
        }

        //don't go past the end of the arr
        if( currentNavIndex >= navElements.length  ) {
            currentNavIndex = navElements.length - 1; //index starts at 0
        }

        //get new nav elem
        let newElem = getCurrentNavElement();

        //focus new elem if txt
        //focusTextInput( newElem );

        //set the new elem with spatial nav highlight class
        addHighlight( newElem );

        //scroll into view, even for TV
        newElem.scrollIntoView(true);
    }
    if( e.key == keyMap.arrowLeft ) {

        //we are at the top, focus on logo, do nothing
        if ( currentNavIndex == 0 ) return;

        let currentElem = getCurrentNavElement();

        //blur if text input
        unfocusTextInput( currentElem );

        //rm highlight class from curr elem
        removeHighlight( currentElem );

        //mv the index
        currentNavIndex--;

        //get new nav elem
        let newElem = getCurrentNavElement();

        //focus new elem if txt
        //focusTextInput( newElem );

        //add nav select highlight class to current elem
        addHighlight( newElem );

        //scroll if nec
        newElem.scrollIntoView(true);
    }
    if( e.key == keyMap.arrowRight ) {
        //we are at the bottom, go no further
        if( currentNavIndex >= navElements.length - 1 ) {
            if( debugTV ) console.log("you have reached the bottom");
            return;
        }
        
        let currentElem = getCurrentNavElement();

        //blur if text input
        unfocusTextInput( currentElem );

        //rm highlight class from curr elem
        removeHighlight( currentElem );

        //advance index
        currentNavIndex++;

        //get new nav elem
        let newElem = getCurrentNavElement();

        //focus new elem if txt
        //focusTextInput( newElem );

        //add nav select highlight class to current elem
        addHighlight( newElem );

        //scroll if nec
        newElem.scrollIntoView(true);
    }
    
    if( e.key == keyMap.back ) {
        if( isFullscreen ) {
            //toggle video elem from fullscreen to normal
            isFullscreen = false;
            video.style = "width:100%";
        } else {
            //navigate back 1 page (either browse or search UI)
            window.history.back();
        }
    }
    // CLICK to central button on remote control ( = Enter )
    //the enter button has lots of possible actions
    if( e.key === keyMap.enter ) {

        //handle radio buttons
        if( getCurrentNavElement().type == "radio" ) {
            getCurrentNavElement().checked = true;
            return;
        }
        //toggle fullscreen manually, the API is not avail on SMART TV
        if( currentNavIndexId() == 'toggle-fullscreen' ) {
            isFullscreen = true;
            //FIXME make this a class, then add and rm it
            document.querySelector('video').style = "top:0;left:0;width:100vw;height:100vh;object-fit:cover;position:fixed";
            return;
        }

        //MODALS
        //open notifications modal
        if( currentNavIndexId() == 'open-nav-notif' ) {
            //render modal HTML
            const modalHTML = writeNotificationModal();
            const modal = document.querySelector('#modal-nav-container');
            modal.innerHTML = modalHTML;
            //set spatial navigation to include the modal elements
            initSpatialNavigation(modalSpatialNavigationClassName, 1 );
            return;
        }
        //open nav-menu modal
        if( currentNavIndexId() == 'open-nav-menu' ) {
            //render the modal html
            const modalHTML = writeMenuModal(); //navbar.js
            const modal = document.querySelector('#modal-nav-container');
            modal.innerHTML = modalHTML;

            //set spatial navigation to include the modal elements
            initSpatialNavigation(modalSpatialNavigationClassName, 1);
            return;
        }
        //open connection-info modal
        if( currentNavIndexId() == 'connection-status' ) {
            //render modal HTML
            const modalHTML = writeConnStatusModal(); //navbar.js
            const modal = document.querySelector('#modal-nav-container');
            modal.innerHTML = modalHTML;
            //set spatial navigation to include the modal elements
            initSpatialNavigation(modalSpatialNavigationClassName, 1);
            return;
        }
        //open improve-page modal
        if( currentNavIndexId() == 'improve-page-btn' ) {
            //render modal HTML
            const modalHTML = writeSuggestionModal(); // navbar.js
            const modal = document.querySelector('#modal-nav-container'); //this elem is in navbar.php
            modal.innerHTML = modalHTML;
            //set spatial navigation to include the modal elements
            initSpatialNavigation( modalSpatialNavigationClassName, 1 );
            return;
        }
        //close modal
        if( getCurrentNavElement().classList.contains('closeModalBtn') ) {
            closeModal(); // hs.js
            let spatClassname = undefined;
            initSpatialNavigation( spatClassname, indexDuringModal); // reset navigation elem and provide previous index to have it present on close
            return;
        }

        // check for links in elem and children
        if ( getCurrentNavElement().querySelector('a') || getCurrentNavElement().tagName == "A" ) {
            //nb getCurrentNavElement().querySelector('a') returns null if there are no A type child elements
            //nb we assume any spatial elem which contains a link has only one such link
            var link = ( getCurrentNavElement().querySelector('a') === null ) ? getCurrentNavElement().href : getCurrentNavElement().querySelector('a').href;
            if( link ) {
                //open link in browser
                window.location.href = link;
            }                
        }
        // text input is in focus
        if( inputTypes.includes( getCurrentNavElement().type ) ) {
            //most search boxes are dynamic and fetch with keypress listener

            /*
                when navigating with arrows into text inputs we don't allow focus as
                this brings up virtual input when no USB keybd is present (ie using remote for input)
                when we press enter and a text input is highlighted we focus() to bring up the virtual
                keyboard. The next keypress (a-z) will be from the virtual keyboard or USB keyboard
                TODO it may need a prompt on the screen if isTV=true
            */
            getCurrentNavElement().focus();
        }
        // text input continued
        if( getCurrentNavElement().tagName == "TEXTAREA" ) {
            //focus() as for text input
            getCurrentNavElement().focus();
        }
        //  BUTTON is the selected elem (also an icon elem )
        if( getCurrentNavElement().tagName == 'BUTTON' || getCurrentNavElement().tagName == 'I' ) {
            //sometimes an <i> icon element is clicked ie on front UI search
            getCurrentNavElement().click(); // simulate a click on the button, there are listeners for each btn
        }
        // special case of movies ( selected elem is a movie poster )
        if( getCurrentNavElement().classList.contains('movie-poster') ) {
            let link = getCurrentNavElement().nextElementSibling.dataset.link; //address the span next to the img
            openMovieLink(link); // movies/common.js  
        }
        // special case of movies (selected elem is the movie title in a span )
        if( getCurrentNavElement().classList.contains('movie-title-text') ) {
            let link = getCurrentNavElement().dataset.link;
            openMovieLink(link); // movies/common.js  
        }
    }
    //if no physical USB keyboard connected a virtual keyboard is automat opened when text input is in focus
    //if a virtual keyboard is up, Done=65376, Cancel=65385, remove focus
    if( e.keyCode == "65376" || e.keyCode == "65385" ) {
        showSnackBar( `key pressed = ${e.key}`, 2  );
        //clicking Done or Cancel closes virtual keyboard
        //FIXME I don't think this is needed - we blur on arrow press anyway
        getCurrentNavElement().blur();
    }

});

function addHighlight(e) {
    e.classList.add(spatialNavigationSelectedElemClassName);
}
function removeHighlight(e){
    e.classList.remove(spatialNavigationSelectedElemClassName);
}
// focus or un-focus (blur) if text ( or checkbox /radio ) 
//on tv the virtual keyboard comes up when arrow keys pressed while text input in focus
function focusTextInput( e ) {
    if( e.tagName == "INPUT" || e.tagName == "TEXTAREA" ) {
        console.info("focus cursor in this element ", e.tagName );
        e.focus();
    }
    return;
}
function unfocusTextInput( e ) {
    if( e.tagName == "INPUT" || e.tagName == "TEXTAREA" ) {
        console.info("removing focus (blur) in this element ", e.tagName );
        e.blur();
    }
    return;
}
function getCurrentNavElement() {
    return navElements.length && currentNavIndex !== false ? navElements[currentNavIndex] : undefined;
}
function currentNavIndexId() {
    const currentNavElement = getCurrentNavElement()
    return currentNavElement ?  getCurrentNavElement().id: undefined;
}
/*
 * get a nodelist of spatial elements
    either pass 2 args or none
 * @param elemClassname, use this classname to find the elements, optional
    pass as undefined if we pass initNavIndex as well
 * @param initNavIndex initialise the navigation with specific nav index. Used for modals only, optional
*/
function initSpatialNavigation( elemClassname, initNavIndex ) {

    //get curr nav index and save it as previous nav index
    console.info("currentNavIndex = ", currentNavIndex );
    indexDuringModal = currentNavIndex;

    //reset new curr nav index, either number passed as arg, or false
    console.info("resetting currentNavIndex using initNavIndex", initNavIndex );
    currentNavIndex = ( typeof initNavIndex === "number" ) ? initNavIndex : false;

    //global, prob needs resetting because a shorter list is set while in modal
    currentlyAllowedKeyCodes = allKeyValues;

    //spatial class provided, so use it
    if( elemClassname ) {
        //i think this means a modal is opened
        navElements = document.querySelectorAll( `.${elemClassname}` );
        //set the first app box to be spatial nav first elem
        navElements[0].classList.add(spatialNavigationInitClassName);
        numColumns = 1; //if we supply a class name, it must be a modal
        currentlyAllowedKeyCodes = [keyMap.enter, keyMap.arrowUp, keyMap.arrowDown]
    }
    //app first UI
    else if( document.querySelectorAll('.nav-box').length > 0 ) {  
        //app landing page
        navElements = document.querySelectorAll( `.nav-box, .arrowNavElement` );
        //set the first app box to be spatial nav first elem
        let firstBox = document.querySelector('.nav-box'); //nb don't use querySelectorAll, we only want the first
        firstBox.classList.add(spatialNavigationInitClassName);
        numColumns = Math.floor( window.innerWidth / firstBox.offsetWidth  );
    }
    //apps list page
    else if ( document.querySelectorAll('.app-box').length > 0 ) {
        navElements = document.querySelectorAll( ".app-box, .arrowNavElement" ); //incl header bar elems
        //set the first app box to be spatial nav first elem
        let firstBox = document.querySelector('.app-box'); //nb don't use querySelectorAll, we only want the first
        firstBox.classList.add(spatialNavigationInitClassName);
        numColumns = Math.floor( window.innerWidth / firstBox.offsetWidth  );
    }
    //other pages and circs
    else {
        //get nav elem with these classes
        navElements = document.querySelectorAll( ".arrowNavElement, .subTitleHeader" ); 
        //set the first app box to be spatial nav first elem
        //let firstBox = document.querySelector('.arrowNavElement'); //nb don't use querySelectorAll, we only want the first
        //firstBox.classList.add(spatialNavigationInitClassName);
        numColumns =  1; //Math.floor( window.innerWidth / firstBox.offsetWidth  );
    }

    //save nav init elem index
    //we need it on second down arrow keypress after loading
    //navInitElemIndex = null and global 
    // find the elem with nav init class and save the index
    for( var i=0; i< navElements.length; i++ ) {
        if( navElements[i].classList.contains(spatialNavigationInitClassName)) {
            navInitElemIndex = i;
            break;
        }
    }

    // when initial index is given, then it sets the class element. Mostly used on modals
    if(typeof initNavIndex === "number" ) {
        let elementToAdapt = navElements[initNavIndex];
        if(elementToAdapt) {
            elementToAdapt.classList.add('selectedForNav');
        }
    }

    //is it a grid?
    isGridLayout = navElements.length > 1 && numColumns > 1; // t or f

    //print them
    if ( debugTV ) console.info("spatial navigation nodelist is ", navElements );

};