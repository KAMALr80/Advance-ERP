<?php

namespace App\Utils;

use App\Contact;
use App\Business;
use App\Transaction;
use App\WalletTransaction;
use App\Discount;

class LoyaltyUtil extends Util
{
    /**
     * Update customer membership tier based on reward points or spending
     */
    public function updateMembershipTier($contact_id, $business_id)
    {
        $contact = Contact::where('business_id', $business_id)->find($contact_id);
        if (!$contact) {
            return;
        }

        $business = Business::find($business_id);
        $settings = $business->loyalty_settings;

        if (empty($settings['tiers'])) {
            return;
        }

        $tiers = $settings['tiers']; // Assuming array like ['Silver' => 1000, 'Gold' => 5000]
        arsort($tiers); // Sort by highest points first

        $current_points = $contact->total_rp;
        $new_tier = null;

        foreach ($tiers as $tier_name => $required_points) {
            if ($current_points >= $required_points) {
                $new_tier = $tier_name;
                break;
            }
        }

        if ($new_tier && $contact->membership_tier !== $new_tier) {
            $contact->membership_tier = $new_tier;
            $contact->save();
        }
    }

    /**
     * Process wallet transaction (add or deduct)
     */
    public function processWalletTransaction($business_id, $contact_id, $amount, $type = 'credit', $description = '', $transaction_id = null, $user_id = null)
    {
        if ($amount <= 0) return null;

        $wallet_transaction = WalletTransaction::create([
            'business_id' => $business_id,
            'contact_id' => $contact_id,
            'amount' => $amount,
            'type' => $type,
            'description' => $description,
            'transaction_id' => $transaction_id,
            'created_by' => $user_id
        ]);

        $contact = Contact::find($contact_id);
        if ($type === 'credit') {
            $contact->wallet_balance += $amount;
        } else {
            $contact->wallet_balance -= $amount;
        }
        $contact->save();

        return $wallet_transaction;
    }

    /**
     * Process referral rewards
     */
    public function processReferralRewards($business_id, $new_contact_id)
    {
        $new_contact = Contact::find($new_contact_id);
        if (!$new_contact || empty($new_contact->referred_by)) {
            return;
        }

        $referrer = Contact::find($new_contact->referred_by);
        if (!$referrer) return;

        $business = Business::find($business_id);
        $settings = $business->loyalty_settings;

        if (!empty($settings['referral_reward_amount'])) {
            $amount = $settings['referral_reward_amount'];
            
            // Check if already rewarded (could check wallet transactions)
            $already_rewarded = WalletTransaction::where('contact_id', $referrer->id)
                ->where('description', 'like', '%Referral Reward for ' . $new_contact->name . '%')
                ->exists();

            if (!$already_rewarded) {
                $this->processWalletTransaction(
                    $business_id, 
                    $referrer->id, 
                    $amount, 
                    'credit', 
                    'Referral Reward for ' . $new_contact->name
                );
            }
        }
    }

    /**
     * Check and apply digital coupon
     */
    public function validateCoupon($business_id, $coupon_code, $total_amount)
    {
        $discount = Discount::where('business_id', $business_id)
                            ->where('coupon_code', $coupon_code)
                            ->where('is_active', 1)
                            ->first();

        if (!$discount) {
            return ['is_valid' => false, 'message' => 'Invalid Coupon'];
        }

        $now = \Carbon::now();
        if ($discount->starts_at && $now->lt($discount->starts_at)) {
            return ['is_valid' => false, 'message' => 'Coupon not active yet'];
        }
        if ($discount->ends_at && $now->gt($discount->ends_at)) {
            return ['is_valid' => false, 'message' => 'Coupon expired'];
        }

        $discount_amount = 0;
        if ($discount->discount_type == 'fixed') {
            $discount_amount = $discount->discount_amount;
        } elseif ($discount->discount_type == 'percentage') {
            $discount_amount = ($total_amount * $discount->discount_amount) / 100;
        }

        return [
            'is_valid' => true,
            'discount_amount' => $discount_amount,
            'discount_id' => $discount->id
        ];
    }
}
