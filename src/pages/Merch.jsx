import { useState } from 'react';
import Navbar from '../components/Navbar';
import Footer from '../components/Footer';
import Placeholder from '../components/Placeholder';
import ScrollReveal from '../components/ScrollReveal';
import './Merch.css';

const items = [
  { id: 1, name: 'FPW Classic Tee', price: 850, cat: 'Apparel' },
  { id: 2, name: 'FPW Hoodie – Gold Edition', price: 1800, cat: 'Apparel' },
  { id: 3, name: 'Thunder Poster', price: 250, cat: 'Collectibles' },
  { id: 4, name: 'Championship Belt Replica', price: 4500, cat: 'Collectibles' },
  { id: 5, name: 'FPW Snapback Cap', price: 650, cat: 'Apparel' },
  { id: 6, name: 'FPW Training Shorts', price: 950, cat: 'Apparel' },
  { id: 7, name: 'Wrestler Action Figure', price: 1200, cat: 'Collectibles' },
  { id: 8, name: 'FPW Sticker Pack', price: 150, cat: 'Collectibles' },
  { id: 9, name: 'FPW Wristband Set', price: 300, cat: 'Accessories' },
  { id: 10, name: 'FPW Lanyard', price: 180, cat: 'Accessories' },
];

const tabs = ['All', 'Apparel', 'Collectibles', 'Accessories'];

function MerchMarquee({ products }) {
  const doubled = [...products, ...products];
  return (
    <div className="merch-marquee-wrap">
      <div className="merch-marquee">
        {doubled.map((item, i) => (
          <div className="merch-scroll-card" key={i}>
            <Placeholder width={180} height={180} label={item.name} />
            <p className="scroll-card-name">{item.name}</p>
            <p className="scroll-card-price">&#8369;{item.price.toLocaleString()}</p>
          </div>
        ))}
      </div>
    </div>
  );
}

export default function Merch() {
  const [tab, setTab] = useState('All');
  const [selected, setSelected] = useState(null);

  const filtered = tab === 'All' ? items : items.filter((i) => i.cat === tab);

  return (
    <div className="merch-page">
      <Navbar />

      <section className="merch-hero">
        <ScrollReveal>
          <h1 className="merch-heading">MERCH SHOP</h1>
          <p className="merch-sub">Official Filipino Pro-Wrestling merchandise</p>
        </ScrollReveal>
      </section>

      {}
      <section className="merch-featured-section">
        <ScrollReveal>
          <h2 className="merch-section-title">ALL ITEMS</h2>
        </ScrollReveal>
        <MerchMarquee products={items} />
      </section>

      {}
      <section className="merch-shop">
        <ScrollReveal>
          <div className="merch-tabs">
            {tabs.map((t) => (
              <button
                key={t}
                className={`merch-tab ${tab === t ? 'active' : ''}`}
                onClick={() => { setTab(t); setSelected(null); }}
              >
                {t}
              </button>
            ))}
          </div>
        </ScrollReveal>

        {selected ? (
          <ScrollReveal className="merch-detail">
            <div className="merch-detail-img">
              <Placeholder width={360} height={360} label={selected.name} />
            </div>
            <div className="merch-detail-info">
              <h2 className="detail-name">{selected.name}</h2>
              <p className="detail-cat">{selected.cat}</p>
              <p className="detail-price">&#8369;{selected.price.toLocaleString()}</p>
              <p className="detail-desc">
                Official FPW merchandise. Premium quality, limited edition. Show your support for Filipino Pro-Wrestling.
              </p>
              <div className="detail-actions">
                <button className="btn-add-cart">Add to Cart</button>
                <button className="btn-back" onClick={() => setSelected(null)}>Back</button>
              </div>
            </div>
          </ScrollReveal>
        ) : (
          <div className="merch-grid">
            {filtered.map((item) => (
              <ScrollReveal key={item.id}>
                <div className="merch-card" onClick={() => setSelected(item)}>
                  <Placeholder width={220} height={220} label={item.name} />
                  <div className="merch-card-info">
                    <h3 className="merch-card-name">{item.name}</h3>
                    <p className="merch-card-price">&#8369;{item.price.toLocaleString()}</p>
                  </div>
                </div>
              </ScrollReveal>
            ))}
          </div>
        )}
      </section>

      <Footer />
    </div>
  );
}
