export type SocialPlatform = 'tiktok' | 'instagram' | 'facebook' | 'twitter' | 'youtube' | 'other';

export type ScrapedPost = {
  platform: SocialPlatform;
  url: string;
  caption: string;
  author?: string;
  hashtags: string[];
  locationHints: string[];
  thumbnailUrl?: string;
  source: 'oembed' | 'fallback';
};

export type ItineraryDay = {
  day: number;
  title: string;
  location: string;
  /** Approximate coordinates of the day's main location — powers map pins for any destination. */
  coords?: { latitude: number; longitude: number };
  morning: string;
  afternoon: string;
  evening: string;
  tips: string;
};

export type VendorMatch = {
  vendorId: string;
  reason: string;
};

export type Itinerary = {
  id: string;
  /** What the source reel is actually about (e.g. "Santorini, Greece") — lets the UI say "we built you the Jamaica version of this vibe". */
  reelDestination?: string;
  /** IATA code of the trip's main arrival airport (e.g. "KIN", "JTR") — powers flight search/booking. */
  destinationAirport?: string;
  title: string;
  days: number;
  tags: string[];
  vibe: string;
  description: string;
  estimatedBudget: string;
  bestFor: string;
  schedule: ItineraryDay[];
  vendorMatches: VendorMatch[];
  reel: {
    url: string;
    platform: SocialPlatform;
    author?: string;
    caption: string;
    hashtags: string[];
    thumbnailUrl?: string;
  };
  generator: 'claude' | 'minimax';
  createdAt: string;
};

export type VendorType = 'guide' | 'food' | 'stay' | 'transport' | 'attraction' | 'craft';

export type Vendor = {
  id: string;
  name: string;
  type: VendorType;
  specialty: string;
  parish: string;
  bio: string;
  priceFrom?: number;
  whatsapp?: string;
  instagram?: string;
  avatar?: string;
  rating?: number;
  reviews?: number;
  /** Short traveller quotes shown on vendor cards ("what people say"). */
  quotes?: string[];
  verified: boolean;
  /** True for demo seed entries — replaced by real onboarded vendors at launch. */
  sample?: boolean;
  createdAt: string;
};

export type TripLine = {
  kind: 'flight' | 'vendor' | 'note';
  label: string;
  detail?: string;
  /** Null when the line has no bookable price (e.g. an informational note). */
  amount: number | null;
  currency: string;
};

export type Trip = {
  id: string;
  itineraryId: string;
  passenger: string;
  email?: string;
  origin?: string;
  departDate: string;
  returnDate: string;
  flightBookingReference?: string;
  lines: TripLine[];
  totalAmount: number;
  totalCurrency: string;
  status: 'confirmed';
  sandbox: true;
  createdAt: string;
};

export type Lead = {
  id: string;
  vendorId: string;
  itineraryId?: string;
  name?: string;
  contact: string;
  message?: string;
  createdAt: string;
};
