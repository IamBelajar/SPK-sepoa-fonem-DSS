import { fireEvent, render, screen } from '@testing-library/react';
import SubmissionSuccessModal from '../Components/SubmissionSuccessModal';

test('greets the applicant by name, hides any code, and closes on click or Escape', () => {
    const onClose = vi.fn();
    render(<SubmissionSuccessModal name="Pelamar Baru" onClose={onClose} />);
    expect(screen.getByText(/Pelamar Baru/)).toBeInTheDocument();
    expect(screen.queryByText(/kode/i)).not.toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: 'Tutup' }));
    fireEvent.keyDown(window, { key: 'Escape' });
    expect(onClose).toHaveBeenCalledTimes(2);
});
