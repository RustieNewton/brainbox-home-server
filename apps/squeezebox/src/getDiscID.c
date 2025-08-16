#include <stdio.h>
#include "discid/discid.h"

int main( int argc, char *argv[] )
{

	DiscId *disc = discid_new();
//	char* version = discid_get_version_string();

	// the read sparse function can take "/dev/sr0" or "/dev/sg0" as second arg
	//but rpi4 keeps swapping between the 2 when CDs are loaded, using NULL seems to solve this prob and is perm by the API
	//it turns out that sr1 cause this to fail, so now I'm trying to pass the device as an arg
	char* device = argv[1];
	
	if ( discid_read_sparse(disc, device, 0) == 0 ) {
	    fprintf(stderr, "Error: %s\n", discid_get_error_msg(disc));
	    return 1;
	}
//	printf("%s", version );
	printf("%s", discid_get_id(disc));
	discid_free(disc);

	return 0;

}

