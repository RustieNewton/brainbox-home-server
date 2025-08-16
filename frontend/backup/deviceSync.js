const cssUrl = "backup.css"
const ep = "ep.php"

window.addEventListener('DOMContentLoaded', function() {
      createCSSlinks( cssUrl );
      console.info("js and css loaded");
      if ( document.querySelector('.update-button') ) document.querySelector('.update-button').addEventListener('click', updateLatestCTTB);
});

// listener for updating buttons/links

async function updateLatestCTTB(e) {

      let bbxCommand = e.target.id; // the elem id is = to the ep command
      console.info("sending this command",bbxCommand);
      // ep makes a call to repo, either github 
      const serverData = {command:bbxCommand};
      const json = await sendFormData( ep, serverData );
      if( json.errors == "none" ) {
            showSnackBar("app updated, you can download it now", 3);
      } else {
            showSnackBar("App not updated, you can still try to download the existing version", 3);
      }
}