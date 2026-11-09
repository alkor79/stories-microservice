 Create Story 
	- Endpoint - /create
	- Method: POST
	- JSON Fields
		- ad_id 
		- user_id
		- story_name
		- phone
		- mini_image
		- story_provincia
		- story_city (OPTIONAL)
		- ip(ipv4 or ipv6)
		- created_by_admin(OPTIONAL)
		- items:
			- item_link(url);
			- item_type(1 - image,2 - video)
			-item_status(1 - aprroved,0 - pending)
	-returns Json Fields
		- code(200, 4xx)
		- message
		- data: 
			-storyID (id of the new story)

UPDATE Story Details
	- Endpoint: /update/{storyid}/details
	- Method: POST
	- JSON Fields
		- story_name
		- mini_image
		- ip (ipv4 or ipv6)
		- created_by_admin (OPTIONAL)
		
	-returns Json Fields
		- code(200, 4xx)
		- message
	
UPDATE story Locations

	- Endpoint: /update/{storyid}/changelocation
	- Method: POST
	- JSON Fields:
		- ip(ipv4 or ipv6) 
		- created_by_admin(OPTIONAL)
		- provincia (OPTIONAL)
		- city (OPTIONAL)
	
	-returns Json Fields
		- code(200, 4xx)
		- message

UPDATE Add Story Items

	- Endpoint: /update/{storyid}/additems
	- Method: POST
	- JSON Fields:
		- ip(ipv4 or ipv6) 
		- created_by_admin(OPTIONAL)
		- items:
			- item_link(url)
			- item_type(1,2)
			- item_status(0 - pending, 1 - approved)
	-returns Json Fields
		- code(200, 4xx)
		- message
		
UPDATE Reactivate
	- Endpoint: /update/{storyid}/reactivate/{item_id}
	- Method: POST
	-  JSON Fields:
		- ip
		- created_by_admin
	
	-returns Json Fields
		- code(200, 4xx)
		- message

MANAGEMENT Pending Stories 
	- Endpoint: /management/pending
	- method: POST
	- JSON Fields:
		- ip
		- created_by_admin
		
	-returns Json Fields
		- code(200, 4xx)
		- message
		- data(list of stories)
			-fields for each story:
				- id
				- ad_id
				- story_name
				- creation_date
				- mini_image
				- expiration_date
				- story_status
				- story_provincia
				- story_city
				- last_change
				- items (list of pending items in story)
					- id 
					- item_link
					- item_type
					- item_status
					- likes
					- item_expire
					- item_code
		
MANAGEMENT Active Stories 
	- Endpoint: /management/active
	- method: POST
	- JSON Fields:
		- ip
		- created_by_admin
		- user_id(optional) 
		- city (optional)
		- ad_id (optional)
		- expiration_min(optional) - default current time
		- expiration_max(optional) - default null
	-returns Json Fields
		- code(200, 4xx)
		- message
		- data(list of stories)
			-fields for each story:
				- id
				- ad_id
				- story_name
				- creation_date
				- mini_image
				- expiration_date
				- story_status
				- story_provincia
				- story_city
				- last_change
				- items (list of items in story)
					- id 
					- item_link
					- item_type
					- item_status
					- likes
					- item_expire
					- item_code
				
		
MANAGEMENT Get Story 
	- Endpoint: /management/{storyid}/getstory
	- method: POST
	- JSON Fields:
		- ip
		- created_by_admin
		
MANAGEMENT Approve 
	- Endpoint: /management/{storyid}/approve
	- method: POST
	- JSON Fields:
		- ip
		- created_by_admin
		- items
			- item_id
			- item_status(1- approve, 2-deny)
			
	-story status will be approved if there is atleast one item approved
			
MANAGEMENT deny/disable
	- Endpoint: /management/{storyid}/approve
	- method: POST
	- JSON Fields:
		- ip
		- created_by_admin
	- disable all the items in the story no matter the current status 
	
List City Stories
	- Endpoint: /citylist/{city}/{ip}
	- method: Get
	- return Stories(as json)
		- code ( 200 success, 4xxx error)
		- Message: String Messge
		- data:
			list of stories with fields
				- story_name
				- mini_image
				- ago: string with last changelocation
			    - viewed(by ip)
				- items_count(number of items)
				-items(list of active and not expired items in story):
					- item_link(url of item)
					- item_code(unique code of item)
					- item_type (1 - image, 2 - video )
					- viewed(from ip)
					- likes
					- liked(from ip)
		
List Province Stories
	- Endpoint: /provincelist/{province}/{ip}
	- method: Get
	- return Stories(as json)
		- code ( 200 success, 4xxx error)
		- Message: String Messge
		- data:
			list of stories with fields
				- story_name
				- mini_image
				- ago: string with last changelocation
			    - viewed(by ip)
				- items_count(number of items)
				-items(list of active and not expired items in story):
					- item_link(url of item)
					- item_code(unique code of item)
					- item_type (1 - image, 2 - video )
					- viewed(from ip)
					- likes
					- liked(from ip)
		
					
Mark Story Item as Viewed
	- Enpoint: /view
	- method: POST
	-JSON fields:
		- code(unique item code)
		- ip(user ip)	

Mark Story Item as Liked
	- Enpoint: /like
	- method: POST
	-JSON fields:
		- code(unique item code)
		- ip(user ip)	
