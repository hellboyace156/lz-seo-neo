<?php
namespace HJL\AnswerReadySEO\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Industry presets and the schema.org business types a location can use. PURE (no WordPress calls).
 */
class Industry {

	const FOOD    = array( 'Restaurant', 'CafeOrCoffeeShop', 'BarOrPub', 'Bakery', 'FastFoodRestaurant', 'IceCreamShop', 'Brewery', 'Winery', 'FoodEstablishment' );
	const LODGING = array( 'Hotel', 'LodgingBusiness', 'Motel', 'Resort', 'Hostel', 'BedAndBreakfast' );

	/**
	 * Industry key => label and the business type pre-selected for it.
	 */
	public static function presets() {
		return array(
			'general'      => array( 'label' => 'General business / not sure', 'type' => 'LocalBusiness' ),
			'restaurant'   => array( 'label' => 'Restaurant, cafe, bar', 'type' => 'Restaurant' ),
			'hospitality'  => array( 'label' => 'Hotel, resort, travel', 'type' => 'Hotel' ),
			'retail'       => array( 'label' => 'Retail store / e-commerce', 'type' => 'Store' ),
			'services'     => array( 'label' => 'Professional or local services', 'type' => 'ProfessionalService' ),
			'health'       => array( 'label' => 'Healthcare, dental, clinic', 'type' => 'MedicalClinic' ),
			'beauty'       => array( 'label' => 'Beauty, spa, fitness', 'type' => 'HealthAndBeautyBusiness' ),
			'education'    => array( 'label' => 'Education, training', 'type' => 'EducationalOrganization' ),
			'real_estate'  => array( 'label' => 'Real estate', 'type' => 'RealEstateAgent' ),
			'automotive'   => array( 'label' => 'Automotive', 'type' => 'AutomotiveBusiness' ),
			'home_services' => array( 'label' => 'Home and construction services', 'type' => 'HomeAndConstructionBusiness' ),
			'online'       => array( 'label' => 'Online business / blog / agency (no storefront)', 'type' => 'Organization' ),
		);
	}

	public static function industries() {
		$out = array();
		foreach ( self::presets() as $k => $p ) {
			$out[ $k ] = $p['label'];
		}
		return $out;
	}

	/**
	 * Selectable schema.org types: type => label.
	 */
	public static function business_types() {
		$types = array(
			'Organization', 'LocalBusiness', 'Restaurant', 'CafeOrCoffeeShop', 'BarOrPub', 'Bakery', 'FastFoodRestaurant',
			'IceCreamShop', 'Brewery', 'Winery', 'FoodEstablishment',
			'Hotel', 'LodgingBusiness', 'Motel', 'Resort', 'Hostel', 'BedAndBreakfast', 'TravelAgency',
			'Store', 'ClothingStore', 'ElectronicsStore', 'FurnitureStore', 'GroceryStore', 'HomeGoodsStore', 'JewelryStore', 'BookStore', 'PetStore', 'ShoppingCenter',
			'ProfessionalService', 'LegalService', 'AccountingService', 'FinancialService', 'InsuranceAgency', 'RealEstateAgent', 'EmploymentAgency',
			'MedicalClinic', 'Dentist', 'Physician', 'Pharmacy', 'Optician', 'VeterinaryCare', 'Hospital',
			'HealthAndBeautyBusiness', 'BeautySalon', 'HairSalon', 'DaySpa', 'NailSalon', 'HealthClub', 'SportsActivityLocation',
			'EducationalOrganization', 'School', 'ChildCare', 'Library',
			'AutomotiveBusiness', 'AutoRepair', 'AutoDealer', 'AutoRental', 'GasStation',
			'HomeAndConstructionBusiness', 'Plumber', 'Electrician', 'GeneralContractor', 'Locksmith', 'MovingCompany', 'RoofingContractor',
			'EntertainmentBusiness', 'ArtGallery', 'Museum', 'MovieTheater', 'NightClub',
			'DryCleaningOrLaundry', 'SelfStorage', 'TouristInformationCenter',
		);
		$out = array();
		foreach ( $types as $t ) {
			$out[ $t ] = trim( preg_replace( '/(?<!^)([A-Z])/', ' $1', $t ) );
		}
		return $out;
	}

	public static function types() {
		return array_keys( self::business_types() );
	}

	public static function valid_type( $type ) {
		return in_array( (string) $type, self::types(), true );
	}

	public static function is_food( $type ) {
		return in_array( (string) $type, self::FOOD, true );
	}

	public static function is_lodging( $type ) {
		return in_array( (string) $type, self::LODGING, true );
	}

	/**
	 * Default business type for an industry key.
	 */
	public static function default_type( $industry ) {
		$p = self::presets();
		return isset( $p[ $industry ] ) ? $p[ $industry ]['type'] : 'LocalBusiness';
	}

	/**
	 * Reservation result type for ReserveAction.
	 */
	public static function reservation_result( $type ) {
		if ( self::is_food( $type ) ) {
			return 'FoodEstablishmentReservation';
		}
		return self::is_lodging( $type ) ? 'LodgingReservation' : 'Reservation';
	}
}
