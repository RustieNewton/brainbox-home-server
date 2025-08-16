/*
     scan.js
*/
document.addEventListener( 'click', async e => {

    	//SCAN ITEM from nav menu
	if( e.target.id == 'scan-menu-btn' ) {
		toggleClass('nav-btns-div','viz','no-viz')
		toggleVizWithId('scan-item')
		//start the camera and display the results lovingly
		//capture a bitmap to the browser
		var canvasElem = document.querySelector('#scan-item canvas');
		var videoElem = document.querySelector('#scan-item video');
		initVideo( canvasElem, videoElem );
		console.log('trying to start a video');
	}
	//scan barcode
	if( e.target.id == 'snap-scan') {
		console.log('you want to capture the barcode');
		//capture a bitmap to the browser
		var canvasElem = document.querySelector('#scan-item canvas');
		var videoElem = document.querySelector('#scan-item video');
		let context = canvasElem.getContext('2d')
		context.drawImage( videoElem, 0, 0, canvasElem.width, canvasElem.height )
		//show the canvas elem
		canvasElem.style.display = 'block'
		//hide video elem
		videoElem.style.display = 'none'
		//stop the video capture
		videoElem.srcObject.getVideoTracks().forEach(track => track.stop());	
		//pass the 	
	}
	//retry barcode scan
	if( e.target.id == 'retry-scan') {
		var canvasElem = document.querySelector('#scan-item canvas');
		var videoElem = document.querySelector('#scan-item video');
		initVideo( canvasElem, videoElem );
		console.log('restarting video for capture')	
	}
	//save barcode scan
	if( e.target.id == 'save-scan') {
		console.log('retrying to save barcode');
		//pass bitmap pixels to a barcode reader library
		//TODO yes I know	
	}

}