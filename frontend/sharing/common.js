//common
const ep = "ep.php";
// nb dont declar debugging, its in hs.js

async function fetchCustomGroups() {
	const serverData = {
		command: "fetch-custom-groups"
	}
	console.info("sending data", serverData);
	const json = await sendFormData(ep, serverData );
	if( json.errors == "none") {
		console.info(json);
		return json.data;
	} else {
		console.error(json.errors);
	}
}
async function fetchUsers() {
	const serverData = {
		command: "fetch-users"
	}
	console.info("sending data", serverData);
	const json = await sendFormData(ep, serverData );
	if( json.errors == "none") {
		console.info(json);
		return json.data;
	} else {
		console.error(json.errors);
	}
}