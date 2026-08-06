/**
 * Flight search + test booking via Duffel's sandbox (https://duffel.com).
 * With a test API key (duffel_test_...) this searches REAL airline schedules
 * and creates real sandbox orders with a booking reference (PNR) — no money,
 * no tickets issued. Enabled when DUFFEL_API_KEY is set.
 */

const DUFFEL = 'https://api.duffel.com';

export class FlightsError extends Error {
  status: number;
  constructor(message: string, status = 502) {
    super(message);
    this.name = 'FlightsError';
    this.status = status;
  }
}

export function flightsEnabled(): boolean {
  return Boolean(process.env.DUFFEL_API_KEY);
}

async function duffel(path: string, method: 'GET' | 'POST', body?: unknown): Promise<any> {
  const key = process.env.DUFFEL_API_KEY;
  if (!key) throw new FlightsError('Flight booking is not configured (missing DUFFEL_API_KEY).', 503);

  const res = await fetch(`${DUFFEL}${path}`, {
    method,
    headers: {
      Authorization: `Bearer ${key}`,
      'Duffel-Version': 'v2',
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    body: body ? JSON.stringify(body) : undefined,
    signal: AbortSignal.timeout(60_000),
  });

  const json: any = await res.json().catch(() => null);
  if (!res.ok) {
    const msg = json?.errors?.[0]?.message || `Duffel error ${res.status}`;
    throw new FlightsError(msg);
  }
  return json?.data;
}

export type FlightOffer = {
  offerId: string;
  airline: string;
  totalAmount: string;
  totalCurrency: string;
  slices: Array<{
    origin: string;
    destination: string;
    departingAt: string;
    arrivingAt: string;
    stops: number;
  }>;
};

function simplifyOffer(offer: any): FlightOffer {
  return {
    offerId: offer.id,
    airline: offer.owner?.name ?? 'Airline',
    totalAmount: offer.total_amount,
    totalCurrency: offer.total_currency,
    slices: (offer.slices ?? []).map((s: any) => {
      const segs = s.segments ?? [];
      return {
        origin: segs[0]?.origin?.iata_code ?? s.origin?.iata_code ?? '',
        destination: segs.at(-1)?.destination?.iata_code ?? s.destination?.iata_code ?? '',
        departingAt: segs[0]?.departing_at ?? '',
        arrivingAt: segs.at(-1)?.arriving_at ?? '',
        stops: Math.max(0, segs.length - 1),
      };
    }),
  };
}

export async function searchFlights(params: {
  origin: string;
  destination: string;
  departureDate: string;
  returnDate?: string;
}): Promise<FlightOffer[]> {
  const slices: Array<{ origin: string; destination: string; departure_date: string }> = [
    { origin: params.origin, destination: params.destination, departure_date: params.departureDate },
  ];
  if (params.returnDate) {
    slices.push({ origin: params.destination, destination: params.origin, departure_date: params.returnDate });
  }

  const data = await duffel('/air/offer_requests?return_offers=true', 'POST', {
    data: { slices, passengers: [{ type: 'adult' }], cabin_class: 'economy' },
  });

  const offers = (data?.offers ?? []).slice(0, 5).map(simplifyOffer);
  if (!offers.length) throw new FlightsError('No flights found for that route and date — try another origin airport.', 404);
  return offers;
}

export type BookedFlight = {
  bookingReference: string;
  orderId: string;
  airline: string;
  totalAmount: string;
  totalCurrency: string;
  passenger: string;
};

export async function bookFlight(params: {
  offerId: string;
  givenName: string;
  familyName: string;
  email: string;
}): Promise<BookedFlight> {
  // Fetch the offer for its passenger id, price, and currency.
  const offer = await duffel(`/air/offers/${params.offerId}`, 'GET');
  const passengerId = offer?.passengers?.[0]?.id;
  if (!passengerId) throw new FlightsError('Offer expired — search again and pick a fresh one.');

  const order = await duffel('/air/orders', 'POST', {
    data: {
      type: 'instant',
      selected_offers: [params.offerId],
      payments: [{ type: 'balance', currency: offer.total_currency, amount: offer.total_amount }],
      passengers: [
        {
          id: passengerId,
          title: 'mr',
          gender: 'm',
          given_name: params.givenName,
          family_name: params.familyName,
          born_on: '1998-06-15',
          email: params.email,
          phone_number: '+18765550100',
        },
      ],
    },
  });

  return {
    bookingReference: order.booking_reference,
    orderId: order.id,
    airline: order.owner?.name ?? offer.owner?.name ?? 'Airline',
    totalAmount: order.total_amount ?? offer.total_amount,
    totalCurrency: order.total_currency ?? offer.total_currency,
    passenger: `${params.givenName} ${params.familyName}`,
  };
}
