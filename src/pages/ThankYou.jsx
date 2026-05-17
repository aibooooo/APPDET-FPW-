import { Link } from 'react-router-dom';
import Navbar from '../components/Navbar';
import FPWLogo from '../components/FPWLogo';
import Placeholder from '../components/Placeholder';
import ScrollReveal from '../components/ScrollReveal';
import './ThankYou.css';

export default function ThankYou() {
  return (
    <div className="thankyou-page">
      <Navbar />
      <div className="thankyou-hero">
        <ScrollReveal className="thankyou-content">
          <FPWLogo size="medium" />

          <div className="thankyou-card">
            <h1 className="thankyou-heading">THANK YOU FOR REGISTERING!</h1>
            <p className="thankyou-sub">
              Your account has been created. A verification link has been sent to your email.
            </p>
            <p className="thankyou-small">Check your inbox and click the link to verify your account.</p>

            <div className="thankyou-silhouettes">
              <Placeholder width={120} height={180} type="portrait" label="Wrestler 1" />
              <Placeholder width={120} height={180} type="portrait" label="Wrestler 2" />
              <Placeholder width={120} height={180} type="portrait" label="Wrestler 3" />
              <Placeholder width={120} height={180} type="portrait" label="Wrestler 4" />
            </div>

            <div className="thankyou-event">
              <p className="event-label">GET YOUR TICKETS NOW</p>
              <p className="event-date">APRIL 1</p>
              <Link to="/tickets" className="btn-tickets">Buy Tickets</Link>
            </div>
          </div>
        </ScrollReveal>
      </div>
    </div>
  );
}
