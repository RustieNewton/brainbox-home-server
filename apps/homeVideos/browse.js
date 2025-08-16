/*
	browse.js supporting browse.php in home videos app
*/

let fileListContainer = document.getElementById('file-list-container');
let topDir = "/videos"; // nb requires leading /

//called by common.js
function initApp() {

  	createCSSlinks( "browse.css" ); 

	document.title = "Home video files";

	// make the UI visible
	userInterface.classList.remove("hidden");

	// Call this function after user login
	loadDirectory(topDir);

	console.debug("browse.js loaded");
}
async function loadDirectory(relativePath) {

	var serverData = new Object();
	serverData.command = "get-dir-contents";
	serverData.directoryToScan = relativePath; // requires a leading / 
	if(debugging) console.log("sending this data", serverData );
	const json = await sendFormData( ep, serverData ); 
	//handle reply
	if( json.errors == 'none' ) {
		//change display
		if(debugging) console.info( json.data);
		renderFileList(json.data, relativePath);
	} else {
		showSnackBar( json.report, 3);
		console.error(json);
	}	
}
function renderFileList(videosArr, currentPath) {

    /* videoData is an array of arrays
        filepath
        isDir
        ctime
        mtime
        atime
        videoCreationTime
        we will add other metadata from fs and homeVideos db later
        videos that are uploaded by copyToTheBox are processed by fileProcessor
        and the results put into 
            fs.fs and 
            videos.videos, 
            videos.detected_faces, 
            videos.recognised_faces

    */
    fileListContainer.innerHTML = "";

    if (currentPath && currentPath !== "") {
        const upBtn = document.createElement("button");
        upBtn.textContent = "⬆️ Up";
        upBtn.onclick = () => {
            const parentPath = currentPath.split("/").slice(0, -1).join("/");
            loadDirectory(parentPath || topDir);  // up one or parent
        };
        fileListContainer.appendChild(upBtn);
    }

    if( videosArr.length == 0 ) {
    	//nothing in the dir, say so
    	let messageDiv = document.createElement('h4');
    	messageDiv.innerHTML =  `Nothing found here`;
    	fileListContainer.appendChild(messageDiv);
		return;
    } 

    const ul = document.createElement("ul");

    //write the list
    videosArr.forEach(videoData => {

        // FIXME sort the list so dir come first

		const isDir = videoData['isDir']; //fullPath.endsWith("/");
		const fileName = videoData['filepath'].split("/").filter(Boolean).pop(); // prevents empty strings

        const li = document.createElement("li");

        const label = document.createElement("span");
        label.textContent = (isDir ? "📁 " : "📄 ") + fileName;
        label.onclick =() => {
            openVideoInPlayer(videoData['filepath']);
        }
        const actions = document.createElement("div");

        if (isDir) {
            const openBtn = document.createElement("button");
            openBtn.textContent = "Open";
            openBtn.onclick = () => {
                loadDirectory(currentPath + "/" + fileName); //currentPath is an arg
            };
            actions.appendChild(openBtn);
        }

        const infoBtn = document.createElement("button");
        infoBtn.textContent = "Info";
        infoBtn.onclick = () => {
            openInfoModal(videoData);
        };
        actions.appendChild(infoBtn);

        li.appendChild(label);
        li.appendChild(actions);
        ul.appendChild(li);
    });

    fileListContainer.appendChild(ul);
}
function openInfoModal(videoData) {
    console.info("opening a modal");
    console.info(videoData);
    let modalContainer = document.getElementById('modal-container');

    //formatted_creation_date = (videoData['videoCreationTime']) ? getDateForDisplay(videoData['videoCreationTime']) : "not found";
    formatted_mtime = new Date(videoData['mtime'] * 1000).toLocaleDateString('en-US', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })
    formatted_ctime = new Date(videoData['ctime'] * 1000).toLocaleDateString('en-US', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })
    formatted_atime = new Date(videoData['atime'] * 1000).toLocaleDateString('en-US', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })


    videoLen = 0;

    let HTML = `    
    <div class="bb-modal-container test" z-index="1" >
        <div class="bb-modal-content">
            <button class="closeModalBtn"  onclick="closeModal(this)" >&times;</button>

            <!-- container for modal below the close modal btn -->
            <div style="margin-top: 50px" >

                <p>Last time content was modified (mtime): ${formatted_mtime} </p>
                <p>Time uploaded (ctime): ${formatted_ctime} </p>
                <p>Last time vidoe was accessed (atime): ${formatted_atime} </p>
            </div>
        </div>
    </div>`;
    modalContainer.innerHTML = HTML;
}
function openVideoInPlayer(realpath) {
    //replace /srv with /hdd in the realpath to get a hyperlink for a browser
    let link = realpath.replace("srv","hdd");
    console.info("hyperlink will be");
    let videoPlayerPath = "videoPlayer.php?v=";
    // data passed as GET request
    //     GET[v]  ie /hdd/videos/videoAlbum/video_to_play.mp4
    let url = videoPlayerPath + link;
    window.open(url);

}