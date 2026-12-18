import type { PricingTier, PricingTiers, Tour } from "../data/tours";

export type TourPricingMode = "private" | "group";

function matchingTier(tiers: PricingTier[], guests: number) {
  return tiers.find((tier) => guests >= tier.min && (tier.max === null || guests <= tier.max));
}

export function getGuestPricePerPerson(
  tour: Pick<Tour, "price" | "pricingTiers">,
  mode: TourPricingMode,
  guests: number,
) {
  const safeGuests = Math.max(1, Math.floor(guests));
  const pricing = tour.pricingTiers as PricingTiers | undefined;
  const tier = pricing && pricing.mode !== "none" ? matchingTier(pricing[mode] ?? [], safeGuests) : undefined;
  return tier?.price ?? tour.price;
}

export function getChildPricePerPerson(
  tour: Pick<Tour, "price" | "pricingTiers">,
  mode: TourPricingMode,
  guests: number,
) {
  const safeGuests = Math.max(1, Math.floor(guests));
  const pricing = tour.pricingTiers as PricingTiers | undefined;
  const tier = pricing && pricing.mode !== "none" ? matchingTier(pricing[mode] ?? [], safeGuests) : undefined;
  return pricing?.childPrice?.[mode] ?? tier?.price ?? tour.price;
}

export function calculateGuestTotal(
  tour: Pick<Tour, "price" | "pricingTiers">,
  mode: TourPricingMode,
  guests: number,
) {
  const safeGuests = Math.max(1, Math.floor(guests));
  return getGuestPricePerPerson(tour, mode, safeGuests) * safeGuests;
}

export function calculateTourTotal(
  tour: Pick<Tour, "price" | "pricingTiers">,
  mode: TourPricingMode,
  adults: number,
  children = 0,
) {
  const safeAdults = Math.max(0, Math.floor(adults));
  const safeChildren = Math.max(0, Math.floor(children));
  const totalGuests = Math.max(1, safeAdults + safeChildren);
  return getGuestPricePerPerson(tour, mode, totalGuests) * safeAdults
    + getChildPricePerPerson(tour, mode, totalGuests) * safeChildren;
}
