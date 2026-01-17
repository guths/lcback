I want to build the models for my auction website, the auctions gonna be created by scraping data from other auction websites.
So it's not necessary to create store methods for the properties.

Models needed:

Address
use the google maps api to validate the address, becasue the data is coming from scraping, so it may be inaccurate and I need to make sure the address is valid.

seller
seller that is responsible for the auction, it should have:
name
type (company, bank, individual, financial institution, government, judicial authority)
registration_number
address (one-to-one relationship with Address) (optional)
photo (optional)


Property
should have a one-to-one relationship with Address.
title
process, like the number of the process of the auction
total_footage
utility_footage
bedrooms
bathrooms
year_built
auction_type
description
seller (many-to-one relationship with Seller)
property_type (enum: house, apartment, land, commercial)
property_registration_number
start_auction_date
occupation_status (enum: occupied, unoccupied)
end_auction_date
observations (text)
visitation (boolean)
parking_spaces (integer)
land_area (float)
avaliation_value 
construction_area
create other fields as necessary.
and create a table to store the bids, in brasil the system have bids with dates and values, so create a Bid model with:
date
value
and a many-to-one relationship with Property.

dont use float to store monetary values, use decimal instead.
it's a laravel application, so use the conventions of laravel for naming and relationships.
create factories, migrations and seeders for each model, for now, do not create any controller or service




