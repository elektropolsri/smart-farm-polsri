<?php

return [
    'title' => 'Fertilizer Recommendation',
    'subtitle' => 'Centroid Defuzzification (0–1) & Engineering Knowledge — N, P, K Parameters (4 Sensors)',

    'crop' => 'Crop',
    'coconut' => 'Coconut',
    'rubber' => 'Rubber',

    'export_excel' => 'Export Excel',
    'export_pdf' => 'Export PDF',
    'search' => 'Search devices...',

    'historical_info' => ':crop historical data: :count records. Not real-time data.',
    'historical_data' => 'Historical data',
    'updated' => 'Updated',
    'no_sensor_data' => 'No sensor data available.',
    'zero_warning' => 'All NPK values are zero. Verify measurement validity before fertilization.',
        'quality_all_zero' => 'Inspection Required',
        'quality_all_zero_desc' => 'All NPK values are zero. Check sensor conditions and measurement validity before applying fertilizer.',

        'quality_partial_zero' => 'Verification Required',
        'quality_partial_zero_desc' => 'Some NPK values are zero. Verify the measurements before using fertilizer recommendations.',

        'quality_positive' => 'Positive NPK Values',
        'quality_positive_desc' => 'All NPK values are positive. Agronomic validity of the measurements still needs to be confirmed.',

        'quality_invalid' => 'Invalid Data',
        'quality_invalid_desc' => 'Some NPK values are missing, negative, or invalid. Recheck the measurement data.',

        'quality_simulation' => 'Fuzzy Mamdani results should be validated before fertilizer application.',

    'soil_data' => 'Soil Data (Sensor — N, P, K)',
    'fertilizer_result' => 'Fertilizer Recommendation Results (0–1)',

    'element' => 'Nutrient',
    'score' => 'Score',
    'category' => 'Category',
    'fertilizer' => 'Fertilizer',

    'apply' => 'Apply',
    'do_not_apply' => 'Do Not Apply',
    'not_needed' => 'No Application Needed',
    'check_required' => 'Further Review Required',

    'recommendation' => 'Fertilizer Recommendation',
    'no_fertilizer' => 'No fertilizer application is needed',

    'npk_chart' => 'Soil Nutrient Comparison Chart (N, P, K)',
    'score_chart' => 'Defuzzification Score Chart (0–1)',
    'hourly' => 'Hourly Interval',

    'nitrogen' => 'Nitrogen',
    'phosphorus' => 'Phosphorus',
    'potassium' => 'Potassium',

    'urea_score' => 'Urea Score',
    'sp36_score' => 'SP-36 Score',
    'kcl_score' => 'KCl Score',

    'manual_test' => 'Manual Mamdani Fuzzy Testing',
    'calculate' => 'Calculate Recommendation',
    'calculating' => 'Calculating...',
    'calculation_result' => 'Calculation Results',
    'calculation_failed' => 'Fuzzy calculation failed.',

    'report_title' => 'FERTILIZER RECOMMENDATION REPORT',
    'method' => 'Method',
    'time' => 'Time',
    'sensor' => 'Sensor',
    'decision' => 'Decision',
    'total_data' => 'Total historical records',
    'page' => 'Page',
    'of' => 'of',

    'no_export_data' => 'No data available for export.',
    'no_chart_data' => 'No historical data available for the chart.',
    'pdf_error' => 'PDF library could not be loaded.',
    'chart_error' => 'Chart.js library could not be loaded.',
    'manual_mode' => 'Testing mode: NPK values are entered manually, not actual sensor data.',
    'soil_plain' => 'Soil Data',
    'crop_type' => 'Crop Type',
    'running' => 'Running the Mamdani fuzzy algorithm...',
    'expired' => 'Session expired. Please reload the page.',
    'login_expired' => 'Login session expired. Please sign in again.',
    'active_rules' => 'Active Rules',
    'success' => 'Mamdani fuzzy calculation successful.',
    'pdf_note' => 'Historical data - NPK in mg/kg - Verify measurements before fertilization.',
    'very_low' => 'Very Low',
    'low' => 'Low',
    'normal' => 'Normal',
    'high' => 'High',
    'very_high' => 'Very High',

    'mqtt_data' => 'MQTT Data',
    'no_data_status' => 'No Data',
    'data_source_info' => ':crop: :count records (:historical historical, :mqtt MQTT).',
    'scenario_unknown_crop' => 'The crop at the sensor location has not been confirmed. Recommendations are calculated for the selected crop.',
    'scenario_other_crop' => 'A different crop was measured. Recommendations are calculated for the selected crop.',
    'calculation_note' => 'Fertilizer recommendations are calculated from sensor NPK data using the Fuzzy Mamdani rule base for the selected crop.',
];