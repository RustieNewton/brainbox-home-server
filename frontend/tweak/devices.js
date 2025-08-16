
window.addEventListener('click', async e => {

    if( e.target.id == 'confirm-device') {
      await addDevice();
    }
    if( e.target.id == 'delete-device') {
      await deleteDevice();
    }
    
});
async function initApp() {

    createCSSlinks( cssUrl );
    console.log("loaded initapp");
    await checkDevice();
  
}

async function checkDevice(){

  console.log ("checking device");

  var obj = new Object();
  obj.command = 'check-device';
  obj.deviceStr = deviceObj.deviceIDStr; //created onload
  console.log ("sending data ", obj );
  const json = await sendFormData( ep, obj );
  if ( json.errors == 'none' ) {
    console.log (json);
    if( json.data.length > 0 ) {
      document.querySelector('#confirmed').classList.remove('hidden');
    } else {
      document.querySelector('#not-confirmed').classList.remove('hidden');
    }
  } else {
    console.log (json);
  }
}
async function addDevice(){

  console.log ("adding device");

  var obj = new Object();
  obj.command = 'add-device';
  obj.description = document.querySelector('#description').value;
  obj.maker = document.querySelector('#maker').value;
  obj.model = document.querySelector('#model').value;
  obj.deviceStr = deviceObj.deviceIDStr; //created onload
  console.log ("sending data ", obj );

  const json = await sendFormData( ep, obj );
  if ( json.errors == 'none' ) {
    document.querySelector('#main').innerHTML= showFinish("Device added");
  } else {
    showSnackBar(json.errors, 4 );
    console.log (json);
  }
}
async function deleteDevice(){
  console.log ("deleting device");

  var obj = new Object();
  obj.command = 'delete-device';
  obj.deviceStr = deviceObj.deviceIDStr; //created onload
  console.log ("sending data ", obj );

  const json = await sendFormData( ep, obj );
  if ( json.errors == 'none' ) {
      document.querySelector('#confirmed').classList.add('hidden');
      document.querySelector('#not-confirmed').classList.remove('hidden');
      showSnackBar("Device deleted", 5 );
  }
  
}

function showFinish( message="Thank you" ) {
  return `
  <div class="finished-container" >
    <div>Message is:${message}</div>
    <div><a href="index.php"><button>Tweak more</button></a></div>
    <div><a href="/index.php"><button>Home</button></a></div>
  </div>
  `
}