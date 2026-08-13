import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import type { Itinerary, Lead, Trip, Vendor } from '../types.js';
import { seedVendors } from '../data/vendors.seed.js';

type DB = {
  itineraries: Record<string, Itinerary>;
  vendors: Record<string, Vendor>;
  leads: Lead[];
  trips?: Record<string, Trip>;
};

const here = dirname(fileURLToPath(import.meta.url));
const DB_PATH = join(here, '..', '..', 'data', 'db.json');

/**
 * JSON-file-backed store with in-memory fallback. On a normal server the data
 * survives restarts; on read-only serverless filesystems writes fail silently
 * and the store degrades to per-instance memory (fine for a hackathon; swap
 * for Postgres/Redis when it matters).
 */
class Store {
  private db: DB;
  private canPersist = true;

  constructor() {
    this.db = this.load();
    for (const v of seedVendors) {
      if (!this.db.vendors[v.id]) this.db.vendors[v.id] = v;
    }
  }

  private load(): DB {
    try {
      return JSON.parse(readFileSync(DB_PATH, 'utf8')) as DB;
    } catch {
      return { itineraries: {}, vendors: {}, leads: [] };
    }
  }

  private persist() {
    if (!this.canPersist) return;
    try {
      mkdirSync(dirname(DB_PATH), { recursive: true });
      writeFileSync(DB_PATH, JSON.stringify(this.db, null, 2));
    } catch {
      this.canPersist = false;
    }
  }

  saveItinerary(it: Itinerary) {
    this.db.itineraries[it.id] = it;
    this.persist();
  }

  getItinerary(id: string): Itinerary | undefined {
    return this.db.itineraries[id];
  }

  listItineraries(limit = 20): Itinerary[] {
    return Object.values(this.db.itineraries)
      .sort((a, b) => b.createdAt.localeCompare(a.createdAt))
      .slice(0, limit);
  }

  listVendors(filter?: { type?: string; parish?: string }): Vendor[] {
    let vendors = Object.values(this.db.vendors);
    if (filter?.type) vendors = vendors.filter((v) => v.type === filter.type);
    if (filter?.parish) {
      const p = filter.parish.toLowerCase();
      vendors = vendors.filter((v) => v.parish.toLowerCase().includes(p));
    }
    return vendors.sort((a, b) => (b.rating ?? 0) - (a.rating ?? 0));
  }

  getVendor(id: string): Vendor | undefined {
    return this.db.vendors[id];
  }

  saveVendor(v: Vendor) {
    this.db.vendors[v.id] = v;
    this.persist();
  }

  saveTrip(trip: Trip) {
    (this.db.trips ??= {})[trip.id] = trip;
    this.persist();
  }

  getTrip(id: string): Trip | undefined {
    return this.db.trips?.[id];
  }

  saveLead(lead: Lead) {
    this.db.leads.push(lead);
    this.persist();
  }

  listLeads(vendorId?: string): Lead[] {
    return vendorId ? this.db.leads.filter((l) => l.vendorId === vendorId) : this.db.leads;
  }
}

export const store = new Store();
