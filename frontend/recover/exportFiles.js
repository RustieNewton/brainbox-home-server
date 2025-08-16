/*
	exportFiles.js supporting exportFiles.php
*/

//some elem def in common.js
const fileListContainer = document.getElementById('file-list-container');

//called by common.js
function initApp() {

  	createCSSlinks( "export.css" ); //if nec

	document.title = "Export files";

	// add listeners
	mountBtn.addEventListener('click', mountUSB );
	unmountBtn.addEventListener('click', unmountUSB );

	// make the UI visible
	userInterface.classList.remove("hidden");

	// Call this function after user login
	loadDirectory("");

	console.debug("exportFiles.js loaded");
}
async function copyToUSB(pathToCopy) {
	//get data
	var serverData = new Object();
	serverData.command = "copy-to-usb";
	serverData.path = pathToCopy; 
	if (debugging) console.log("sending this data", serverData );
	const json = await sendFormData( ep, serverData );
	//handle reply
	if( json.errors == 'none' ) {
		showSnackBar("File copied",3);

	} else if (json.errors == "not mounted") {
		showSnackBar("Click 'Find it' button, then try again",4);
		if( debugging ) console.info(json.errors);
	} else {
		showSnackBar( "something went wrong, check the logs", 3);
		console.error(json);
	}	
}
async function loadDirectory(relativePath) {

	var serverData = new Object();
	serverData.command = "get-dir-contents";
	serverData.directoryToScan = relativePath;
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
function renderFileList(filePaths, currentPath) {

    fileListContainer.innerHTML = "";

    if (currentPath && currentPath !== "") {
        const upBtn = document.createElement("button");
        upBtn.textContent = "⬆️ Up";
        upBtn.onclick = () => {
            const parentPath = currentPath.split("/").slice(0, -1).join("/");
            loadDirectory(parentPath || "");
        };
        fileListContainer.appendChild(upBtn);
    }

    if( filePaths.length == 0 ) {
    	//nothing in the dir, say so
    	let messageDiv = document.createElement('h4');
    	messageDiv.innerHTML =  `Nothing found here`;
    	fileListContainer.appendChild(messageDiv);
		return;
    } 

    const ul = document.createElement("ul");

    //write the list
    filePaths.forEach(fullPath => {

		const isDir = fullPath.endsWith("/");
		const fileName = fullPath.split("/").filter(Boolean).pop(); // prevents empty strings

        const li = document.createElement("li");

        const label = document.createElement("span");
        label.textContent = (isDir ? "📁 " : "📄 ") + fileName;

        const actions = document.createElement("div");

        if (isDir) {
            const openBtn = document.createElement("button");
            openBtn.textContent = "Open";
            openBtn.onclick = () => {
                loadDirectory(currentPath + "/" + fileName);
            };
            actions.appendChild(openBtn);
        }

        const copyBtn = document.createElement("button");
        copyBtn.textContent = "Copy to USB";
        copyBtn.onclick = () => {
            copyToUSB(currentPath + "/" + fileName);
        };
        actions.appendChild(copyBtn);

        li.appendChild(label);
        li.appendChild(actions);
        ul.appendChild(li);
    });

    fileListContainer.appendChild(ul);
}
