async function initApp() {
    await setupVideo();
    console.log("video ready");
}
async function setupVideo() {
    // Grab elements, create settings, etc.
    var video 		= document.querySelector('video');
    var startBtn 	= document.querySelector("button#start");
    var pauseBtn 	= document.querySelector("button#pause");
    var stopBtn 	= document.querySelector("button#stop");
    var sendBtn 	= document.querySelector("button#send");
    var constraints = { 
        'audio': true, 
        'video': true 
    }

    // Get access to the camera!
    if(navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        
        navigator.mediaDevices.getUserMedia( constraints )
        .then(function(stream) {
            video.srcObject = stream  // old way, don't use now .... window.URL.createObjectURL(stream)
            video.play()  //start

        });
    }

    /*
        video: { width: 1280, height: 720 }  
        video: { frameRate: { ideal: 10, max: 15 } } 
        video: { facingMode: "user" / "environment" }
    */
    // start
    startBtn.addEventListener("click", function() {

        if(navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {

            navigator.mediaDevices.getUserMedia( constraints )
            .then(function(stream) {

                video.srcObject = stream  // old way, don't use now .... window.URL.createObjectURL(stream)
                video.play()  //start

            });
        }
    });

    //stop
    stopBtn.addEventListener("click", function() {
        video.stop();
    });

    //pause
    pauseBtn.addEventListener("click", function() {
        video.pause();
    });
    //restart
    restartBtn.addEventListener("click", function() {
        video.start();
    });

    //send video 
    //FIXME this is seriously out of date!!
    sendBtn.addEventListener( 'click', function() {

        //use BLOB API
        //	const videoBlob = new Blob(  )

        var form = new FormData()
        //	form.append( 'videoBlob', videoBlob )

        //create AJAX API
        var xhr = new XMLHttpRequest()

        xhr.onreadystatechange = function() {

            if (xhr.readyState == 4 && xhr.status == 200) {
                console.log( xhr.responseText )
                console.log( xhr.status )
            }
        }

        xhr.open( "POST", epUrl );
        //set blob headers
        xhr.setRequestHeader( 'Content-Type', 'application/octet-stream' );
        xhr.setRequestHeader( 'Content-Disposition', 'attachment' );
        xhr.send( form );

    });

}