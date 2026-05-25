<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Business;

class LoyaltyController extends Controller
{
    /**
     * Update loyalty settings for a business
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function updateSettings(Request $request)
    {
        if (!auth()->user()->can('business_settings.access')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = $request->session()->get('user.business_id');
            $business = Business::findOrFail($business_id);

            $loyalty_settings = $request->only(['tiers', 'referral_reward_amount', 'birthday_reward_amount']);
            
            // Format tiers properly if it comes as an array of name => points
            if ($request->has('tier_names') && $request->has('tier_points')) {
                $tiers = [];
                $names = $request->input('tier_names');
                $points = $request->input('tier_points');
                
                foreach ($names as $key => $name) {
                    if (!empty($name) && !empty($points[$key])) {
                        $tiers[$name] = (float)$points[$key];
                    }
                }
                $loyalty_settings['tiers'] = $tiers;
            }

            $business->loyalty_settings = $loyalty_settings;
            $business->save();

            $output = ['success' => 1,
                            'msg' => __('lang_v1.success')
                        ];

        } catch (\Exception $e) {
            \Log::emergency("File:" . $e->getFile(). "Line:" . $e->getLine(). "Message:" . $e->getMessage());

            $output = ['success' => 0,
                            'msg' => __('messages.something_went_wrong')
                        ];
        }

        return redirect()->back()->with('status', $output);
    }
}
