<?php

// config for IbrahimBougaoua/FilamentSortOrder
return [

    /** Add the tables to be migrated */
    'tables' => [
        'device_parts',
        'services',
    ],

    /* The column name to be used for sorting */
    'sort_column_name' => 'sort_order',

    /* Sort Order asc or desc */
    'sort' => 'asc',
];
