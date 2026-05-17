import { Link } from 'react-router-dom';
import Navbar from '../components/Navbar';
import Footer from '../components/Footer';
import FPWLogo from '../components/FPWLogo';
import Placeholder from '../components/Placeholder';
import ScrollReveal from '../components/ScrollReveal';
import './Home.css';

const FEATURED_VIDEOS = [
  { id: 1, label: 'Peterson vs Parker' },
  { id: 2, label: 'Leilah wins over Marilag' },
  { id: 3, label: 'Banker Paulo throws a bag' },
  { id: 4, label: "Thunder claps Anthony's Face" },
];

const SPONSORS = [
  'MountainFew', 'Monkeyb', 'WaterUp', 'REBUSCO',
  'SanDusk', 'LiftMon', 'DynaVid', 'WheelS', 'ToyotF', 'ShPrints',
];

const NEWS_ITEMS = Array.from({ length: 6 }, (_, i) => ({
  id: i + 1,
  headline: `#1 RANKED\nMATCH HIGHLIGHTS`,
  sub: 'FPW Breaking News',
}));

export default function Home() {
  return (
    <div className="home-page">
      <Navbar />

      {}
      <section className="home-hero">
        <div className="home-hero-silhouettes">
          <div className="hero-sil hero-sil-1" />
          <div className="hero-sil hero-sil-2" />
          <div className="hero-sil hero-sil-3" />
        </div>
        <div className="home-hero-content">
          <FPWLogo size="large" />
          <div className="home-hero-event">
            <p className="hero-watch">WATCH ON</p>
            <h1 className="hero-date">APRIL 1</h1>
            <Link to="/tickets" className="hero-cta">GET YOUR TICKETS HERE NOW!</Link>
          </div>
        </div>
      </section>

      {}
      <ScrollReveal>
        <section className="home-featured">
          <h2 className="section-title">Featured</h2>
          <div className="featured-main">
            <Placeholder width="100%" height={340} type="landscape" />
            <div className="featured-overlay">
              <span className="featured-date">March 3, 2026</span>
              <h3 className="featured-headline">
                BACK TO BACK FIGHT WITH THE<br />ADAMSON AND THE FAMILY
              </h3>
            </div>
          </div>
          <div className="featured-thumbs">
            {FEATURED_VIDEOS.map((v) => (
              <div key={v.id} className="featured-thumb">
                <Placeholder width="100%" height={100} type="video" label={v.label} />
              </div>
            ))}
          </div>
        </section>
      </ScrollReveal>

      {}
      <ScrollReveal>
        <section className="home-sponsors">
          <h3 className="sponsors-label">SPONSORED BY:</h3>
          <div className="sponsors-track">
            <div className="sponsors-scroll">
              {SPONSORS.concat(SPONSORS).map((s, i) => (
                <span key={i} className="sponsor-name">{s}</span>
              ))}
            </div>
          </div>
        </section>
      </ScrollReveal>

      {}
      <ScrollReveal>
        <section className="home-news">
          <h2 className="section-title">News</h2>
          <div className="news-grid">
            {NEWS_ITEMS.map((item) => (
              <div key={item.id} className="news-card">
                <Placeholder width="100%" height={130} />
                <div className="news-card-body">
                  <p className="news-headline">{item.headline}</p>
                  <span className="news-sub">{item.sub}</span>
                </div>
              </div>
            ))}
          </div>
        </section>
      </ScrollReveal>

      <Footer />
    </div>
  );
}
