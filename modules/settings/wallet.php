<?php

return [
    'wallet' => [
        'title' => 'Wallet', 'icon' => 'wallet',
        'fields' => [
            'wallet_recharge_enabled' => ['type' => 'toggle', 'label' => 'Students can recharge their wallet', 'default' => true, 'help' => 'Online gateway when it is set up, otherwise bKash, Nagad or Rocket verified by staff under Growth > Wallet recharges.'],
            'wallet_recharge_min' => ['type' => 'number', 'label' => 'Smallest recharge (Tk)', 'default' => 50],
            'wallet_recharge_max' => ['type' => 'number', 'label' => 'Largest recharge (Tk)', 'default' => 10000],
            'wallet_withdraw_enabled' => ['type' => 'toggle', 'label' => 'Students can withdraw referral earnings', 'default' => true, 'help' => 'Only referral rewards that are not spent or withdrawn yet can be cashed out. Recharged money stays in the wallet.'],
            'wallet_withdraw_min' => ['type' => 'number', 'label' => 'Smallest withdrawal (Tk)', 'default' => 100],
        ],
    ],
];
