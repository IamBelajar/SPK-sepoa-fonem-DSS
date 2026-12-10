import { fireEvent, render, screen } from '@testing-library/react';
import SubmissionSuccessModal from '../SubmissionSuccessModal';

test('shows applicant code and closes on click', () => {
    const onClose = vi.fn();
    render(<SubmissionSuccessModal code="A21" name="Pelamar Baru" onClose={onClose} />);
    expect(screen.getByText('A21')).toBeInTheDocument();
    expect(screen.getByText(/Pelamar Baru/)).toBeInTheDocument();
    fireEvent.click(screen.getByRole('button', { name: 'Tutup' }));
    expect(onClose).toHaveBeenCalledOnce();
});
