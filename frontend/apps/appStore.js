//on load fetch apps_index.json from datakey.io root dir
const repoUrl = "https://datakey.io/server_apps" 
const appsCategoryResource = `${repoUrl}/apps_index.json`;
const appsCategorySelector = document.querySelector('#appsCategorySelector')

//apps_listing.json from datakey.io website
const appsListingResource = `${repoUrl}apps_listing.json`;
const appsListingDiv = document.querySelector('main')

var app_category; //global container to capture the selected app category

//write select list onload
window.addEventListener('load', async e => {
	//TODO cache the whole json file, this is run onload, so will refresh each time the page is loaded
	//read the 
	updateListing()
})

appsCategorySelector.addEventListener('change', async e => {
	//capture the selected value
	app_category = e.target.value
	//pass the option value (= category) to the updateApps() function
	updateApps( app_category )
})

async function updateListing() {
	
	let a = await fetch( appsCategoryResource, {mode: 'cors',cache: "no-store" });
	let b = await a.json();
	//the json is an array of json objects  called 'apps'
	appsCategorySelector.innerHTML = b.app_categories.map(appsListing).join('\n');

}
function appsListing(category) {

	return `<option value="${category}">${category}</option>`;

}

async function updateApps( category ) {
	//category might be "wellbeing" or "news/info", it is an array of objects

	//TODO save to sessionStorage ...
	let c = await fetch( appsListingResource, {mode: 'cors', cache: "no-store" });
	let appsList = await c.json();
	console.log(appsList)
	let subList = appsList[`${category}`] 
	//the json is an array of json objects  called 'apps'
	appsListingDiv.innerHTML = subList.map(createListing).join('\n');

}

function createListing(app) {
	/*nb each app has the following data in apps_listing.json
		{
		      "appID": "553626799HTDLOCG",
		      "lang": "en",
		      "tags": [ "news", "information" ],
		      "name": "News feed for Brainbox",
		      "short_name": "Brainfeed",
		      "version": "0.5",
		      "description": "Get suitable news for your brain",
		      "screenshots": [
			{
			  "src": "screenshot.webp",
			  "sizes": "1280x720",
			  "type": "image/webp"
			}
		      ],
		      "theme_colour": "#070934",
		      "developer_name": "Rupert Newton",
		      "developer_id": "p5tpgp45p5pgpffpd",
		      "developer_url": "https://website.newton.house",
		      "developer_payment_address": {
			"bitcoin": "xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
		      }
		}

	*/
	//orig tried url string with GET data, but had problems with url encode, and decode, using POST instead

	return `
		<div class="app-container">
		    <h2>${app.short_name} ( ${app.version} )</h2>
		    <img src="${repoUrl}${app.short_name}/${app.screenshots[0].src}" height="160" width="250" />
		    <p>${app.name}</p>
		    <p>${app.description} (<a href="${app.developer_url}" >${app.developer_name}</a> )</p>
		    <button form="${app.appID}" class="w3-btn colour2 textcolour5" >Install</button>
		    <form id="${app.appID}" action="/installApp.php" method="POST" >
		    <input type="hidden" name="appID" value="${app.appID}" />
		    <input type="hidden" name="developer_id" value="${app.developer_id}" />
		    <input type="hidden" name="version" value="${app.version}" />
		    <input type="hidden" name="short_name" value="${app.short_name}" />
		    <input type="hidden" name="description" value="${app.description}" />
		    <input type="hidden" name="icon_path" value="${app.icon_path}" />
		    <input type="hidden" name="app_category" value="${app_category}" />
		    <input type="hidden" name="theme_colour" value="${app.theme_colour}" />
		    </form>
		</div>
	`;
}

console.log(`loaded appStore.js`)
